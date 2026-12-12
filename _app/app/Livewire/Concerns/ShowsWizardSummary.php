<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\ConfigurationError;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Content\MeasuringGuide;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\PricingService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * The wizard's summary (SHB-14), price detail (SHB-20), the last price kept while the price limit holds (SHB-19) and the
 * measuring guide panel (SHB-08). The component declares `product`, `groups`, `choices`, `widthMm`, `heightMm`, `quantity`,
 * `priceThrottled`, `pricing`, `visibleGroups()`, `optionNames()`, `saleFor()`, `validConfiguration()` and `chosenServices`.
 *
 * @property-read array{title: string, blocks: list<array<string, mixed>>}|null $measuringGuide
 * @property-read array{breakdown: PriceBreakdown|null, errors: list<ConfigurationError>} $pricing
 * @property-read list<array{name: string, totalMinor: int}> $chosenServices
 */
trait ShowsWizardSummary
{
    /** The last total the page showed, in the zone's currency; it stays on the page while the price limit holds. */
    #[Locked]
    public ?int $keptTotalMinor = null;

    private function rememberTotal(): void
    {
        $breakdown = $this->pricing['breakdown'];

        if ($breakdown instanceof PriceBreakdown) {
            $sale = $this->saleFor($breakdown);
            $this->keptTotalMinor = $this->totalsFor($breakdown, $sale, [])['line'];
        } elseif (! $this->priceThrottled) {
            $this->keptTotalMinor = null;
        }
    }

    /**
     * Every choice made so far, in step order.
     *
     * @return list<array{label: string, value: string}>
     */
    public function selections(): array
    {
        // A product without a size (a remote, a chain) has no size step, so its summary has no size row either (T3A-014).
        $rows = $this->product->type->requiresDimensions() ? [['label' => (string) __('store.wizard.size'), 'value' => $this->sizeSummary() ?? (string) __('wizard.not_chosen')]] : [];

        foreach ($this->visibleGroups() as $step) {
            $rows[] = ['label' => $step['group']->translatedOrDefault('name', app()->getLocale()) ?? $step['group']->code_key, 'value' => $this->chosenName($step) ?? (string) __('wizard.not_chosen')];
        }

        return $rows;
    }

    public function sizeSummary(): ?string
    {
        return $this->widthMm === null || $this->heightMm === null ? null : (string) __('wizard.size_value', [
            'width' => $this->centimetreText($this->widthMm), 'height' => $this->centimetreText($this->heightMm),
        ]);
    }

    /**
     * What the shopper still has to fill in before the cart takes the size in the form: the width, the height and every required group
     * without a value, in page order. Nothing is missing while only finished sizes wait and the form is empty. `target` is the id of the
     * field, or the code of the group whose heading the page scrolls to.
     *
     * @return list<array{label: string, target: string}>
     */
    public function missingParts(): array
    {
        if ($this->lines !== [] && ! $this->currentMeasureHasInput()) {
            return [];
        }

        $parts = [];

        if ($this->madeToMeasure) {
            $unit = $this->unit()->value;

            if ($this->widthMm === null) {
                $parts[] = ['label' => (string) __('store.wizard.width', ['unit' => $unit]), 'target' => 'widthInput'];
            }

            if ($this->heightMm === null) {
                $parts[] = ['label' => (string) __('store.wizard.height', ['unit' => $unit]), 'target' => 'heightInput'];
            }
        }

        foreach ($this->visibleGroups() as $step) {
            if ($this->isRequiredGroup($step['group']) && $this->chosenName($step) === null) {
                $parts[] = ['label' => $step['group']->translatedOrDefault('name', app()->getLocale()) ?? $step['group']->code_key, 'target' => $step['group']->code_key];
            }
        }

        return $parts;
    }

    /**
     * @param  array{group: OptionGroup, options: list<Option>}  $step
     */
    public function chosenName(array $step): ?string
    {
        foreach ($step['options'] as $option) {
            if (($this->choices[$step['group']->code_key] ?? null) === $option->value_key) {
                return $this->optionNames()[$option->id];
            }
        }

        return null;
    }

    /**
     * How the unit price is made up, as the zone shows amounts: base, every surcharge, the dealer and campaign reductions and the
     * VAT. A dealer also sees the retail price next to their own (SHB-20).
     *
     * @return array{rows: list<array{label: string, amount: string}>, retail: string|null, own: string, vatLabel: string|null}
     */
    public function priceDetail(PriceBreakdown $breakdown): array
    {
        $display = app(PriceDisplay::class);
        $zone = $display->zone();
        $net = fn (int $minor): int => $display->gross($minor, $this->product, $zone) - $display->shownTaxOf($minor, $this->product, $zone);
        $text = fn (int $shownMinor): string => ($shownMinor < 0 ? '−' : '').$this->formatMoney($this->money(abs($shownMinor)));
        $signed = static fn (int $minor): int => $minor < 0 ? -1 : 1;
        $amount = fn (int $minor): string => $text($signed($minor) * $net(abs($minor)));

        $rows = [['label' => (string) __('wizard.detail.base'), 'amount' => $amount($breakdown->baseMinor)]];

        foreach ($breakdown->optionLines as $line) {
            if ($line->amountMinor !== 0) {
                $rows[] = ['label' => $this->optionNames()[$line->optionId] ?? (string) __('wizard.detail.option'), 'amount' => $amount($line->amountMinor)];
            }
        }

        if ($breakdown->groupDiscountMinor > 0) {
            $rows[] = ['label' => (string) __('wizard.detail.dealer_discount'), 'amount' => $amount(-$breakdown->groupDiscountMinor)];
        }

        $sale = $this->saleFor($breakdown);
        $unitNet = $sale === null ? $breakdown->unitNetMinor : $sale->netMinor;

        if ($sale !== null && $unitNet < $breakdown->unitNetMinor) {
            $rows[] = ['label' => (string) __('wizard.detail.campaign'), 'amount' => $amount($unitNet - $breakdown->unitNetMinor)];
        }

        if ($display->includesTax($zone, $this->product)) {
            $rows[] = ['label' => (string) __('store.checkout.vat'), 'amount' => $text($display->shownTaxOf($unitNet, $this->product, $zone))];
        }

        $retail = $this->retailUnitMinor($breakdown);

        return [
            'rows' => $rows,
            'retail' => $retail === null ? null : $this->formatMoney($this->money($retail)),
            'own' => $this->formatMoney($this->money($this->shown($unitNet, $sale === null ? $breakdown->enteredUnitMinor : $sale->enteredMinor))),
            'vatLabel' => $display->label($zone, $this->product),
        ];
    }

    /**
     * The retail unit price a dealer's own price is compared with; null for everyone else.
     */
    public function retailUnitMinor(PriceBreakdown $breakdown): ?int
    {
        $configuration = $breakdown->isDealerPriced() ? $this->validConfiguration() : null;

        if (! $configuration instanceof ValidConfiguration) {
            return null;
        }

        $retail = app(PricingService::class)->price($configuration);

        return $this->shown($retail->unitNetMinor, $retail->enteredUnitMinor);
    }

    /**
     * @return array{title: string, blocks: list<array<string, mixed>>}|null
     */
    #[Computed]
    public function measuringGuide(): ?array
    {
        return app(MeasuringGuide::class)->in(app()->getLocale());
    }
}
