<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\PriceRequest;
use App\Enums\PriceAdjustmentKind;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\ProductOption;
use App\Services\Catalog\WizardCatalog;
use App\Services\Inventory\FabricStock;
use App\Services\Inventory\StockAvailability;
use App\Services\Pricing\BlockedChoiceReason;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\PricingService;
use App\Settings\InventorySettings;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;

/**
 * What the wizard says about each value before it is chosen: what it adds to the price (SHB-12), why it cannot be chosen
 * (SHB-11) and whether it is sold out for this size (SHB-10). The component declares `product`, `groups`, `choices`, `widthMm`, `heightMm`, `quantity`,
 * `availability()`, `chosenOptionIds()`, `groupId()` and `optionNames()`.
 *
 * @property-read array<int, string> $priceEffects
 * @property-read Collection<int, ProductOption> $productOptions
 * @property-read list<int> $soldOutFabrics
 * @property-read list<int> $soldOutOptions
 */
trait ShowsWizardChoices
{
    private const int BASIS_POINTS_PER_PERCENT = 100;

    /**
     * @return array<int, string> option id => "+108,00 TL" or "+%5 (+76,50 TL)", for the values that change the price
     */
    #[Computed]
    public function priceEffects(): array
    {
        $overrides = $this->productOptions->mapWithKeys(static fn (ProductOption $link): array => [$link->option_id => $link->price_adjustment_override_minor]);
        $variants = null;
        $chosenFabric = $this->chosenFabricId();
        $effects = [];

        foreach ($this->groups as $step) {
            $isFabric = $step['group']->code_key === OptionGroup::FABRIC_CODE;

            foreach ($step['options'] as $option) {
                if ($option->price_adjustment_kind === PriceAdjustmentKind::None) {
                    continue;
                }

                $variant = null;

                // Only a percentage is taken on the base price, which depends on the fabric's variant.
                if ($option->price_adjustment_kind === PriceAdjustmentKind::Percent) {
                    $variants ??= app(WizardCatalog::class)->activeVariants($this->productId)->sortBy('id')->values();
                    $variant = $variants->firstWhere('fabric_option_id', $isFabric ? $option->id : $chosenFabric) ?? ($variants->count() === 1 ? $variants->first() : null);
                }
                $override = $overrides->get($option->id);
                $effect = app(PricingService::class)->optionEffect($this->product, $option, $override, $variant, $this->widthMm, $this->heightMm, $this->groupId());
                $text = $this->effectText($option, $effect);

                if ($text !== null) {
                    $effects[$option->id] = $text;
                }
            }
        }

        return $effects;
    }

    /**
     * Basis points as a percentage with up to two decimals and no trailing zeros, by integer maths: 750 is "7,5", 1000 is "10".
     */
    private function percentText(int $basisPoints): string
    {
        $fraction = $basisPoints % self::BASIS_POINTS_PER_PERCENT;

        return intdiv($basisPoints, self::BASIS_POINTS_PER_PERCENT).($fraction === 0 ? '' : $this->decimalSeparator().rtrim(str_pad((string) $fraction, 2, '0', STR_PAD_LEFT), '0'));
    }

    /**
     * @param  array{net: int, entered: int|null}|null  $effect
     */
    private function effectText(Option $option, ?array $effect): ?string
    {
        $minor = $effect['net'] ?? null;
        $entered = $effect['entered'] ?? null;
        $amount = $minor === null || $minor === 0 ? null : ($minor < 0 ? '−' : '+').$this->formatMoney($this->money($this->shown(abs($minor), $entered === null ? null : abs($entered))));

        if ($option->price_adjustment_kind !== PriceAdjustmentKind::Percent) {
            return $amount;
        }

        if ($option->price_adjustment_bp === 0) {
            return null;
        }

        $number = $this->percentText(abs($option->price_adjustment_bp));
        $percent = (string) __($option->price_adjustment_bp < 0 ? 'wizard.percent_off' : 'wizard.percent_on', ['percent' => $number]);

        return $amount === null ? $percent : $percent.' ('.$amount.')';
    }

    /**
     * @return array<int, string> blocked option id => why it cannot be chosen and what to change
     */
    public function blockedReasons(): array
    {
        $availability = $this->availability();
        $reasons = [];

        foreach ($this->groups as $step) {
            foreach ($step['options'] as $option) {
                if (isset($availability['causes'][$option->id])) {
                    $reasons[$option->id] = app(BlockedChoiceReason::class)->for($option, $availability['causes'][$option->id], $this->optionNames(), app()->getLocale());
                }
            }
        }

        return $reasons;
    }

    /**
     * @return list<int>
     */
    #[Computed]
    public function soldOutFabrics(): array
    {
        $fabricIds = [];

        foreach ($this->groups as $step) {
            if ($step['group']->code_key === OptionGroup::FABRIC_CODE) {
                $fabricIds = array_map(static fn (Option $option): int => $option->id, $step['options']);
            }
        }

        return array_values(array_unique([...$this->fabricsShortForSize(), ...array_intersect($this->soldOutOptions, $fabricIds)]));
    }

    /**
     * @return list<int> fabrics the recipe cannot cover at the entered size, known before the other choices are made
     */
    private function fabricsShortForSize(): array
    {
        if ($this->widthMm === null || $this->heightMm === null || array_filter($this->sizeErrors()) !== []) {
            return [];
        }

        foreach ($this->groups as $step) {
            if ($step['group']->code_key !== OptionGroup::FABRIC_CODE) {
                continue;
            }

            $chosen = [];

            foreach ($this->groups as $other) {
                foreach ($other['options'] as $option) {
                    if (($this->choices[$other['group']->code_key] ?? null) === $option->value_key) {
                        $chosen[$other['group']->id] = $option->id;
                    }
                }
            }

            return app(FabricStock::class)->soldOut($this->product, $step['options'], $this->widthMm, $this->heightMm, $this->quantity, $chosen);
        }

        return [];
    }

    /**
     * Values whose material need exceeds the free stock for the entered size, shown passive as "sold out" (STK-27). With
     * `inventory.allow_backorder` on (STK-34) nothing is sold out: the order is taken and the delivery moves back.
     *
     * @return list<int>
     */
    #[Computed]
    public function soldOutOptions(): array
    {
        if (app(InventorySettings::class)->allow_backorder || $this->priceThrottled || ! $this->priceRequest() instanceof PriceRequest) {
            return [];
        }

        $soldOut = [];

        foreach ($this->groups as $step) {
            foreach ($step['options'] as $option) {
                $request = $this->priceRequest([$step['group']->code_key => $option->value_key] + $this->choices);

                if (! $request instanceof PriceRequest) {
                    continue;
                }

                try {
                    $configuration = app(ConfigurationValidator::class)->validate($request);
                } catch (InvalidConfigurationException) {
                    continue;
                }

                if (! app(StockAvailability::class)->isSellable($configuration)) {
                    $soldOut[] = $option->id;
                }
            }
        }

        return $soldOut;
    }

    /**
     * Values that cannot be ordered because of stock: fabrics the entered size cannot be made from (SHB-10) and, once the
     * choices are complete, any value whose material need exceeds the free stock (STK-27).
     *
     * @return list<int>
     */
    public function unorderableForStock(): array
    {
        return array_values(array_unique([...$this->soldOutFabrics, ...$this->soldOutOptions]));
    }

    /**
     * The values of a step the shop can produce (URT-03).
     *
     * @param  list<Option>  $options
     * @param  array{unmapped: list<int>}  $availability
     * @return list<Option>
     */
    public function producible(array $options, array $availability): array
    {
        return array_values(array_filter($options, static fn (Option $option): bool => ! in_array($option->id, $availability['unmapped'], true)));
    }

    private function chosenFabricId(): ?int
    {
        foreach ($this->groups as $step) {
            if ($step['group']->code_key !== OptionGroup::FABRIC_CODE) {
                continue;
            }

            foreach ($step['options'] as $option) {
                if (($this->choices[OptionGroup::FABRIC_CODE] ?? null) === $option->value_key) {
                    return $option->id;
                }
            }
        }

        return null;
    }
}
