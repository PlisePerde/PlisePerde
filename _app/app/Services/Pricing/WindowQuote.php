<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\OptionLine;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\PriceAdjustmentKind;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Option;
use App\Models\Product;
use App\Services\Content\LiveFacts;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Regions\ZoneCurrency;
use App\Services\Shipping\ProductFreeShipping;
use App\ValueObjects\Dimensions;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * One window priced line by line the way the cart prices it (spec 103 and 104, ADR-0840, ADR-0841): a made-to-measure product at a
 * size, with its default choices and, when it offers it, a chosen mounting, goes through the one pricing path (validator, rounding,
 * pricing service, the VAT of the visitor's zone, the free-shipping rule). The prices page's receipt and the price calculator read
 * the same result, so neither can show a figure the product page would not ask. Beside the lines, every value of the product's
 * priced choices with what it adds to that same window.
 *
 * `totalGrossMinor` is in the zone's currency (as the cart shows it); `totalNetMinor` stays in the base currency, the one the
 * free-shipping threshold is kept in.
 *
 * @phpstan-type WindowLine array{group: string, name: string, rule: string, amount: string, free: bool}
 * @phpstan-type EffectValue array{key: string, name: string, rule: string, amount: string, free: bool}
 * @phpstan-type EffectGroup array{code: string, name: string, values: list<EffectValue>, freeCount: int}
 * @phpstan-type Window array{entered: string, billed: string, area: string, rounded: bool, flat: bool, widthMm: int, heightMm: int, billedWidthMm: int, billedHeightMm: int, squareMetre: string, base: string, baseRule: string, options: list<WindowLine>, net: string, tax: string|null, gross: string, quantity: int, totalNet: string, totalGross: string, totalGrossMinor: int, totalNetMinor: int, shippingFree: bool, threshold: string|null, shippingShortfall: string|null, mounting: string|null, mountingName: string|null, effects: list<EffectGroup>}
 */
final readonly class WindowQuote
{
    /** One square metre, in millimetres a side: the size a per-area amount is quoted at. */
    private const int SQUARE_METRE_SIDE_MM = 1000;

    public function __construct(
        private StartingPrice $starting,
        private ConfigurationValidator $validator,
        private PricingService $pricing,
        private PriceDisplay $display,
        private ZoneCurrency $currency,
        private MoneyFormatter $money,
        private SizeFormatter $sizes,
        private LiveFacts $facts,
        private ProductFreeShipping $freeShipping,
        private BillableSizeResolver $billable,
    ) {}

    /**
     * The window, or null when this product cannot be made at this size (or has no default choices to price with).
     *
     * @param  string|null  $mounting  a value key of the mounting group; null or a key the product does not offer keeps its default
     * @return Window|null
     */
    public function price(Product $product, int $widthMm, int $heightMm, ?string $mounting, int $quantity, string $locale): ?array
    {
        $defaults = $this->starting->configuration($product);

        if ($defaults === null) {
            return null;
        }

        $quantity = max(1, $quantity);

        try {
            $configuration = $this->validator->validate(new PriceRequest($product->id, $defaults->variant->id, $widthMm, $heightMm, $this->withMounting($product, $defaults->options, $mounting), $quantity));
            $breakdown = $this->pricing->price($configuration);
            $squareMetre = $this->pricing->price($this->validator->validate(new PriceRequest($product->id, $defaults->variant->id, self::SQUARE_METRE_SIDE_MM, self::SQUARE_METRE_SIDE_MM, $defaults->optionIds(), 1)));
        } catch (InvalidConfigurationException|LogicException) {
            return null;
        }

        $zone = $this->display->zone();
        $format = fn (int $baseMinor): string => $this->money->format($this->display->money($this->currency->convert($baseMinor, $zone), $zone), $locale);
        // gross() already answers in the zone's currency (net and VAT each converted, as the cart shows them): formatted as it is.
        $shown = fn (int $shownMinor): string => $this->money->format($this->display->money($shownMinor, $zone), $locale);
        $tax = $this->display->taxOf($breakdown->unitNetMinor, $product, $zone, $breakdown->enteredUnitMinor);
        $grossMinor = $this->display->gross($breakdown->unitNetMinor, $product, $zone, $breakdown->enteredUnitMinor);
        $billedWidth = $breakdown->billedWidthMm ?? $widthMm;
        $billedHeight = $breakdown->billedHeightMm ?? $heightMm;
        $area = $billedWidth * $billedHeight;
        $flat = $area <= $this->billable->flatArea();
        $areaLabel = $this->facts->squareMetres($area, $locale, keepZeros: true);
        $currency = $this->display->currencyCode($zone);
        $threshold = $this->freeShipping->thresholdFor($currency);
        $totalNet = $breakdown->unitNetMinor * $quantity;
        $mounting = $this->chosenMounting($configuration, $locale);

        return [
            'entered' => $this->sizes->centimetreSize($widthMm, $heightMm, $locale),
            'billed' => $this->sizes->centimetreSize($billedWidth, $billedHeight, $locale),
            'area' => $areaLabel,
            'rounded' => $billedWidth !== $widthMm || $billedHeight !== $heightMm,
            'flat' => $flat,
            'widthMm' => $widthMm,
            'heightMm' => $heightMm,
            'billedWidthMm' => $billedWidth,
            'billedHeightMm' => $billedHeight,
            'squareMetre' => $format($squareMetre->baseMinor),
            'base' => $format($breakdown->baseMinor),
            'baseRule' => $flat
                ? (string) __('store.prices_page.receipt.flat_rule', ['area' => $this->facts->squareMetres($this->billable->flatArea(), $locale)], $locale)
                : (string) __('store.prices_page.receipt.area_rule', ['price' => $format($squareMetre->baseMinor), 'area' => $areaLabel], $locale),
            'options' => $this->optionLines($breakdown, $format, $areaLabel, $locale),
            'net' => $format($breakdown->unitNetMinor),
            'tax' => $tax === null ? null : $format($tax),
            'gross' => $shown($grossMinor),
            'quantity' => $quantity,
            'totalNet' => $format($totalNet),
            'totalGross' => $shown($grossMinor * $quantity),
            'totalGrossMinor' => $grossMinor * $quantity,
            'totalNetMinor' => $totalNet,
            'shippingFree' => $this->freeShipping->applies($totalNet, $currency),
            'threshold' => $threshold === null ? null : $format($threshold),
            'shippingShortfall' => $threshold === null || $totalNet >= $threshold ? null : $format($threshold - $totalNet),
            'mounting' => $mounting['key'] ?? null,
            'mountingName' => $mounting['name'] ?? null,
            'effects' => $this->effects($product, $configuration, $format, $locale),
        ];
    }

    /**
     * An amount in the shop's base currency as the visitor's zone shows it.
     */
    public function money(int $baseMinor, string $locale): string
    {
        $zone = $this->display->zone();

        return $this->money->format($this->display->money($this->currency->convert($baseMinor, $zone), $zone), $locale);
    }

    /**
     * An amount already in the zone's currency (a sum of `totalGrossMinor`, the list total of several windows) as the zone shows it.
     */
    public function shown(int $shownMinor, string $locale): string
    {
        $zone = $this->display->zone();

        return $this->money->format($this->display->money($shownMinor, $zone), $locale);
    }

    /**
     * Whether an order of this net amount ships free, and what is left to the free-shipping threshold when it does not.
     *
     * @return array{free: bool, shortfall: string|null, threshold: string|null}
     */
    public function shipping(int $netMinor, string $locale): array
    {
        $currency = $this->display->currencyCode($this->display->zone());
        $threshold = $this->freeShipping->thresholdFor($currency);

        return [
            'free' => $this->freeShipping->applies($netMinor, $currency),
            'shortfall' => $threshold === null || $netMinor >= $threshold ? null : $this->money($threshold - $netMinor, $locale),
            'threshold' => $threshold === null ? null : $this->money($threshold, $locale),
        ];
    }

    /**
     * The value key and the name of the mounting the window was priced with, or null when the product has no mounting group.
     *
     * @return array{key: string, name: string}|null
     */
    private function chosenMounting(ValidConfiguration $configuration, string $locale): ?array
    {
        $ids = array_map(static fn (Option $option): int => $option->id, $configuration->options);

        $row = $ids === [] ? null : DB::table('options')
            ->join('option_groups', 'option_groups.id', '=', 'options.option_group_id')
            ->leftJoin('option_translations as t', static fn ($join) => $join->on('t.option_id', '=', 'options.id')->where('t.locale', $locale))
            ->whereIn('options.id', $ids)->where('option_groups.code_key', MountingChoices::GROUP)
            ->first(['options.value_key', 't.name']);

        return $row === null ? null : ['key' => (string) $row->value_key, 'name' => (string) ($row->name ?? $row->value_key)];
    }

    /**
     * The default choices with the given mounting in the mounting group, when the product offers it.
     *
     * @param  list<Option>  $options
     * @return list<int>
     */
    private function withMounting(Product $product, array $options, ?string $mounting): array
    {
        $ids = array_map(static fn (Option $option): int => $option->id, $options);
        $chosen = $mounting === null ? null : $this->offered($product)->where('option_groups.code_key', MountingChoices::GROUP)->where('options.value_key', $mounting)->first(['options.id', 'options.option_group_id']);

        if ($chosen === null) {
            return $ids;
        }

        $swapped = array_map(static fn (Option $option): int => $option->option_group_id === (int) $chosen->option_group_id ? (int) $chosen->id : $option->id, $options);

        return in_array((int) $chosen->id, $swapped, true) ? $swapped : [...$ids, (int) $chosen->id];
    }

    /**
     * Every chosen value as a line: its group, its name, how it is charged and what it adds (a free value says so).
     *
     * @param  Closure(int): string  $format
     * @return list<WindowLine>
     */
    private function optionLines(PriceBreakdown $breakdown, Closure $format, string $area, string $locale): array
    {
        $names = $this->names(array_map(static fn (OptionLine $line): int => $line->optionId, $breakdown->optionLines), $locale);
        $lines = [];

        foreach ($breakdown->optionLines as $line) {
            $row = $names[$line->optionId] ?? null;

            if ($row === null) {
                continue;
            }

            $lines[] = [
                'group' => $row['group'],
                'name' => $row['name'],
                'rule' => match (true) {
                    $line->amountMinor === 0 => '',
                    $line->kind === PriceAdjustmentKind::PerArea->value => (string) __('store.prices_page.receipt.area_rule', ['price' => $format($this->perSquareMetre($breakdown, $line)), 'area' => $area], $locale),
                    $line->kind === PriceAdjustmentKind::Percent->value => (string) __('store.prices_page.percent_of_base', [], $locale),
                    default => (string) __('store.prices_page.per_piece', [], $locale),
                },
                'amount' => $line->amountMinor === 0 ? (string) __('store.prices_page.free', [], $locale) : $format($line->amountMinor),
                'free' => $line->amountMinor === 0,
            ];
        }

        return $lines;
    }

    /**
     * What a per-area surcharge costs a square metre: the amount over the billed area, as the pricing service applied it.
     */
    private function perSquareMetre(PriceBreakdown $breakdown, OptionLine $line): int
    {
        $area = $breakdown->billableAreaMm2 ?? 0;

        return $area === 0 ? $line->amountMinor : intdiv($line->amountMinor * Dimensions::MM2_PER_M2 + intdiv($area, 2), $area);
    }

    /**
     * Each choice group of the product with every value it offers and what that value adds to this window; a group whose values all
     * cost nothing is one line that says how many free values it has.
     *
     * @param  Closure(int): string  $format
     * @return list<EffectGroup>
     */
    private function effects(Product $product, ValidConfiguration $configuration, Closure $format, string $locale): array
    {
        $rows = $this->offered($product)->where('option_groups.is_feature_only', false)
            ->orderBy('option_groups.sort_order')->orderBy('product_options.sort_order')->orderBy('options.sort_order')
            ->get(['options.id', 'options.option_group_id', 'option_groups.code_key as code', 'product_options.price_adjustment_override_minor as override']);
        $options = Option::query()->whereIn('id', $rows->pluck('id'))->get()->keyBy('id');
        $names = $this->names(array_values($rows->map(static fn (object $row): int => (int) $row->id)->all()), $locale);
        $groups = [];

        foreach ($rows as $row) {
            $option = $options->get($row->id);
            $name = $names[(int) $row->id] ?? null;

            if (! $option instanceof Option || $name === null) {
                continue;
            }

            $override = $row->override === null ? null : (int) $row->override;
            $net = $this->pricing->optionEffect($product, $option, $override, $configuration->variant, $configuration->widthMm, $configuration->heightMm)['net'] ?? 0;
            $groupId = (int) $row->option_group_id;
            $groups[$groupId]['code'] = (string) $row->code;
            $groups[$groupId]['name'] = $name['group'];
            $groups[$groupId]['values'][] = [
                'key' => (string) $option->value_key,
                'name' => $name['name'],
                'rule' => match (true) {
                    $net === 0 => (string) __('store.prices_page.free', [], $locale),
                    $option->price_adjustment_kind === PriceAdjustmentKind::PerArea => (string) __('store.prices_page.per_square_metre', ['amount' => $format($this->pricing->optionEffect($product, $option, $override, $configuration->variant, self::SQUARE_METRE_SIDE_MM, self::SQUARE_METRE_SIDE_MM)['net'] ?? 0)], $locale),
                    $option->price_adjustment_kind === PriceAdjustmentKind::Percent => (string) __('store.prices_page.percent_of_base', [], $locale),
                    default => (string) __('store.prices_page.per_piece', [], $locale),
                },
                'amount' => $net === 0 ? '' : $format($net),
                'free' => $net === 0,
            ];
        }

        return array_values(array_map(static function (array $group): array {
            $free = count(array_filter($group['values'], static fn (array $value): bool => $value['free']));

            // A group with nothing to pay reads as one line; listing its values would only repeat "free".
            return ['code' => $group['code'], 'name' => $group['name'], 'values' => $free === count($group['values']) ? [] : $group['values'], 'freeCount' => $free];
        }, $groups));
    }

    /**
     * The active values the product offers, with their groups.
     */
    private function offered(Product $product): Builder
    {
        return DB::table('product_options')
            ->join('options', 'options.id', '=', 'product_options.option_id')
            ->join('option_groups', 'option_groups.id', '=', 'options.option_group_id')
            ->where('product_options.product_id', $product->id)->where('product_options.is_active', true)
            ->where('options.is_active', true)->where('option_groups.is_active', true);
    }

    /**
     * The names of some values and of their groups in a language.
     *
     * @param  list<int>  $ids
     * @return array<int, array{name: string, group: string}>
     */
    private function names(array $ids, string $locale): array
    {
        /** @var array<int, array{name: string, group: string}> */
        return DB::table('options')
            ->join('option_groups', 'option_groups.id', '=', 'options.option_group_id')
            ->join('option_translations', static fn ($join) => $join->on('option_translations.option_id', '=', 'options.id')->where('option_translations.locale', $locale))
            ->join('option_group_translations', static fn ($join) => $join->on('option_group_translations.option_group_id', '=', 'options.option_group_id')->where('option_group_translations.locale', $locale))
            ->whereIn('options.id', $ids)->where('option_groups.is_feature_only', false)
            ->get(['options.id', 'option_translations.name', 'option_group_translations.name as group'])
            ->mapWithKeys(static fn (object $row): array => [(int) $row->id => ['name' => (string) $row->name, 'group' => (string) $row->group]])
            ->all();
    }
}
