<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Province;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ScaledDecimal;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\BillableSizeResolver;
use App\Services\Pricing\PriceAtlas;
use App\Services\Pricing\PriceDisplay;
use App\Services\Regions\DealerNetwork;
use App\Services\Reviews\ReviewLedger;
use App\Services\Store\FreeShippingToken;
use App\Settings\ProductionSettings;
use App\Settings\ServiceSettings;
use App\ValueObjects\Dimensions;

/**
 * The live numbers of an editor-written text (spec 087 design.md, "Teknik Föy"): a token in the text stands for a value the shop
 * really uses, read when the page is built, so an article cannot drift from the price rule, the production day or the service area.
 *
 * Plain tokens: `{size_step}` (10 cm), `{flat_area}` (1 m²), `{order_cutoff}` (14:00), `{service_provinces}`
 * (the provinces with a fitting team, joined), `{service_province_count}` and `{year}` (the shop's calendar year, so a "2026" in a
 * heading turns into 2027 on its own, ADR-0840). Price tokens read the price list (ADR-0840): `{price_from}` (the lowest price of any
 * size), `{price_m2_low}` and `{price_m2_high}` (the cheapest and the dearest square metre), each with the tax label of the visitor's
 * zone ("₺780 + KDV"), so a sentence quotes the figure the list shows; `{free_shipping_threshold}` is the free-shipping threshold
 * (FreeShippingToken). Catalogue tokens read the features page's sheet (FeatureSheet, ADR-0842): `{largest_size}`
 * (150 × 300 cm), `{lead_time}` (2–5 working days), `{tolerance}` (5 mm), `{mounting_count}`, `{profile_colour_count}` and
 * `{model_count}`; the varieties atlas (VarietyAtlas, ADR-0843) gives `{system_count}`, `{mounting_method_count}` and
 * `{usage_area_count}`, the published pages of each kind; the colours page's chart (ColourChart, ADR-0845) gives `{colour_count}`,
 * `{colour_tone_count}` and `{colour_model_count}`; the review ledger (ReviewLedger, spec 109) gives `{review_count}`,
 * `{product_review_count}`, `{store_review_count}` and `{reviewed_product_count}`. A token with no value stays as written, so a missing figure shows instead
 * of a wrong one. Sized tokens take a width and a height in centimetres:
 * `{rounded:87x143}` (the priced size), `{area:87x143}` (the priced area) and `{rule:87x143}` (flat price or area price).
 */
final class LiveFacts
{
    public const array TOKENS = ['{size_step}', '{flat_area}', '{order_cutoff}', '{service_provinces}', '{service_province_count}', '{year}', '{price_from}', '{price_m2_low}', '{price_m2_high}', FreeShippingToken::TOKEN, '{rounded:WxH}', '{area:WxH}', '{rule:WxH}', ...self::SHEET_TOKENS, ...self::ATLAS_TOKENS, ...self::CHART_TOKENS, ...self::DEALER_TOKENS, ...self::REVIEW_TOKENS];

    /** The catalogue's own figures (FeatureSheet, ADR-0842), read only when a text quotes one. */
    public const array SHEET_TOKENS = ['{largest_size}', '{lead_time}', '{tolerance}', '{mounting_count}', '{profile_colour_count}', '{model_count}'];

    /** The number of varieties on the varieties page's axes (VarietyAtlas, ADR-0843), read only when a text quotes one. */
    public const array ATLAS_TOKENS = ['{system_count}', '{mounting_method_count}', '{usage_area_count}'];

    /** The colours page's chart (ColourChart, ADR-0845): fabric colours, tones and models with a colour, read only when quoted. */
    public const array CHART_TOKENS = ['{colour_count}', '{colour_tone_count}', '{colour_model_count}'];

    /** The dealership board (DealerNetwork, ADR-0846): provinces, European countries and all countries open to applications, read only when quoted. */
    public const array DEALER_TOKENS = ['{dealer_province_count}', '{dealer_europe_count}', '{dealer_country_count}'];

    /** The review ledger's counts (ReviewLedger, spec 109): every listed review, the product reviews, the store reviews and the products reviewed. */
    public const array REVIEW_TOKENS = ['{review_count}', '{product_review_count}', '{store_review_count}', '{reviewed_product_count}'];

    private const string SIZED = '/\{(rounded|area|rule):(\d{1,4})x(\d{1,4})\}/';

    private const int MM_PER_CM = 10;

    private const int AREA_SCALE = 2;

    /** @var list<string>|null */
    private ?array $provinces = null;

    public function __construct(
        private readonly BillableSizeResolver $billable,
        private readonly ProductionSettings $production,
        private readonly ServiceSettings $services,
        private readonly SizeFormatter $sizes,
        private readonly MoneyFormatter $numbers,
        private readonly ShopClock $clock,
    ) {}

    /**
     * Every text of a block list (headings, paragraphs, list items, table cells) with its tokens filled.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $blocks
     * @return array<TKey, mixed>
     */
    public function fillAll(array $blocks, string $locale): array
    {
        return array_map(fn (mixed $value): mixed => is_array($value) ? $this->fillAll($value, $locale) : (is_string($value) ? $this->fill($value, $locale) : $value), $blocks);
    }

    public function fill(string $text, string $locale): string
    {
        if (! str_contains($text, '{')) {
            return $text;
        }

        $text = (string) preg_replace_callback(self::SIZED, fn (array $match): string => $this->sized($match[1], (int) $match[2] * self::MM_PER_CM, (int) $match[3] * self::MM_PER_CM, $locale), $text);

        return strtr($text, [
            '{size_step}' => $this->sizes->centimetres($this->billable->roundUp(1), $locale),
            '{flat_area}' => $this->squareMetres($this->billable->flatArea(), $locale),
            '{order_cutoff}' => (string) $this->production->daily_cutoff_time,
            '{service_provinces}' => $this->joined($this->provinceNames(), $locale),
            '{service_province_count}' => (string) count($this->provinceNames()),
            '{year}' => $this->clock->now()->format('Y'),
        ] + (str_contains($text, '{price_') ? $this->prices($locale) : []) + ($this->quotesSheet($text) ? app(FeatureSheet::class)->facts($locale) : []) + ($this->quotesAtlas($text) ? app(VarietyAtlas::class)->facts($locale) : []) + ($this->quotes($text, self::CHART_TOKENS) ? app(ColourChart::class)->facts($locale) : []) + ($this->quotes($text, self::DEALER_TOKENS) ? app(DealerNetwork::class)->facts($locale) : []) + ($this->quotes($text, self::REVIEW_TOKENS) ? app(ReviewLedger::class)->facts($locale) : []) + (str_contains($text, FreeShippingToken::TOKEN) ? [FreeShippingToken::TOKEN => (string) app(FreeShippingToken::class)->fill(FreeShippingToken::TOKEN, $locale)] : []));
    }

    /**
     * @param  list<string>  $tokens
     */
    private function quotes(string $text, array $tokens): bool
    {
        return array_any($tokens, static fn (string $token): bool => str_contains($text, $token));
    }

    private function quotesAtlas(string $text): bool
    {
        foreach (self::ATLAS_TOKENS as $token) {
            if (str_contains($text, $token)) {
                return true;
            }
        }

        return false;
    }

    private function quotesSheet(string $text): bool
    {
        foreach (self::SHEET_TOKENS as $token) {
            if (str_contains($text, $token)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The price tokens, read only when a text quotes one: the price list is priced once a day and cached (PriceAtlas).
     *
     * @return array<string, string>
     */
    private function prices(string $locale): array
    {
        $facts = app(PriceAtlas::class)->facts($locale);

        if ($facts === null) {
            return [];
        }

        $display = app(PriceDisplay::class);
        $zone = $display->zone();
        $label = $display->cardLabel();
        $money = fn (int $minor): string => $this->numbers->format($display->money($minor, $zone), $locale).($label === null ? '' : ' '.$label);

        return ['{price_from}' => $money($facts['fromMinor']), '{price_m2_low}' => $money($facts['squareMetreLowMinor']), '{price_m2_high}' => $money($facts['squareMetreHighMinor'])];
    }

    private function sized(string $kind, int $widthMm, int $heightMm, string $locale): string
    {
        $width = $this->billable->roundUp($widthMm);
        $height = $this->billable->roundUp($heightMm);
        $area = $width * $height;

        return match ($kind) {
            'rounded' => $this->sizes->centimetreSize($width, $height, $locale),
            'area' => $this->squareMetres($area, $locale, keepZeros: true),
            default => (string) __($area <= $this->billable->flatArea() ? 'live_facts.flat_price' : 'live_facts.area_price', [], $locale),
        };
    }

    /**
     * An area in square metres; a table column keeps both decimals so its figures line up ("1,10 m²"), a sentence drops them ("1 m²").
     */
    public function squareMetres(int $areaMm2, string $locale, bool $keepZeros = false): string
    {
        $value = ScaledDecimal::format(ScaledDecimal::ratio($areaMm2, Dimensions::MM2_PER_M2, self::AREA_SCALE), self::AREA_SCALE, $this->numbers->decimalSeparator($locale), $keepZeros);

        return (string) __('live_facts.square_metres', ['value' => $value], $locale);
    }

    /**
     * @param  list<string>  $names
     */
    private function joined(array $names, string $locale): string
    {
        $last = array_pop($names);

        return $names === [] ? (string) $last : implode(', ', $names).__('live_facts.last_joiner', [], $locale).$last;
    }

    /**
     * @return list<string>
     */
    private function provinceNames(): array
    {
        return $this->provinces ??= Province::namesInOrder($this->services->service_provinces);
    }
}
