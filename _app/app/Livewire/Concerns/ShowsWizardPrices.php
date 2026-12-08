<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\OptionLine;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ShownPrice;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\MemberStartingPrice;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Pricing\WizardPriceNotices;
use App\Services\Pricing\WizardTotals;
use App\Services\Production\DeliveryDateEstimator;
use App\ValueObjects\Dimensions;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;

/**
 * How the wizard words and formats what the pricing services return: amounts as the zone shows them, notices and the delivery range.
 * The component declares `product`, `widthMm`, `heightMm` and `quantity`.
 */
trait ShowsWizardPrices
{
    /**
     * "Your size was priced as X × Y cm" when the entered size was rounded up to the size step; null otherwise.
     */
    public function sizeRoundedNotice(PriceBreakdown $breakdown): ?string
    {
        return app(WizardPriceNotices::class)->sizeRounded($breakdown, $this->widthMm, $this->heightMm);
    }

    /**
     * The words under the price (VAT, currency notice, withdrawal exception).
     *
     * @return list<string>
     */
    #[Computed]
    public function priceNotices(): array
    {
        return app(WizardPriceNotices::class)->for($this->product);
    }

    /**
     * The estimated delivery dates for the chosen quantity; null until production and shipping are set up (SHB-15).
     *
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}|null
     */
    #[Computed]
    public function deliveryRange(): ?array
    {
        // The transit days of the visitor's own region (SHB-15), the same zone the cart opens with.
        $zoneId = (int) app(PriceDisplay::class)->zone()?->id;

        return $zoneId === 0 ? null : app(DeliveryDateEstimator::class)->forUnits(max(1, $this->quantity), $zoneId, leadDays: (int) $this->product->production_lead_days);
    }

    /** The delivery range written for the page language. */
    public function delivery(): ?string
    {
        $range = $this->deliveryRange;

        return $range === null ? null : app(DeliveryDateEstimator::class)->label($range, app()->getLocale());
    }

    /**
     * The signed-in group member's own starting price, labelled as the dealer price (B2B-18); null for everyone else.
     */
    #[Computed]
    public function memberStartingPrice(): ?Money
    {
        return app(MemberStartingPrice::class)->for($this->product);
    }

    /**
     * The default size (cm) the starting price is worked out for (FYT-40), so "from" never reads as the cheapest possible size (T2-VG-004).
     */
    #[Computed]
    public function startingSizeLabel(): ?string
    {
        $width = $this->product->measure('default_width_mm');
        $height = $this->product->measure('default_height_mm');

        if ($width === null || $height === null || $width <= 0 || $height <= 0) {
            return null;
        }

        return __('store.starting_size', ['width' => $width / 10, 'height' => $height / 10]);
    }

    #[Computed]
    public function startingPrice(): ?ShownPrice
    {
        return app(ShownPriceResolver::class)->forProduct($this->product);
    }

    /**
     * The running unconditional product discount applied to the chosen configuration (same rule as the page, JSON-LD and feed); null when
     * the product is not on sale or a dealer price already applies.
     */
    public function saleFor(?PriceBreakdown $breakdown): ?ShownPrice
    {
        if (! $breakdown instanceof PriceBreakdown || $breakdown->isDealerPriced()) {
            return null;
        }

        $shown = app(ShownPriceResolver::class)->forNet($this->product, $breakdown->unitNetMinor, app(PriceDisplay::class)->zone(), $breakdown->enteredUnitMinor);

        if (! $shown->onSale) {
            return null;
        }

        // KMP-49: the price history follows the starting configuration, so only that configuration may be compared with it.
        return $this->isStartingConfiguration($breakdown) ? $shown : $shown->withoutComparison();
    }

    private function isStartingConfiguration(PriceBreakdown $breakdown): bool
    {
        $start = app(StartingPrice::class)->for($this->product);

        return $start instanceof PriceBreakdown
            && $start->variantId === $breakdown->variantId
            && $start->billableAreaMm2 === $breakdown->billableAreaMm2
            && $start->billedWidthMm === $breakdown->billedWidthMm
            && $start->billedHeightMm === $breakdown->billedHeightMm
            && $start->listUnitNetMinor === $breakdown->listUnitNetMinor
            && array_map(static fn (OptionLine $line): array => $line->toArray(), $start->optionLines) === array_map(static fn (OptionLine $line): array => $line->toArray(), $breakdown->optionLines);
    }

    /**
     * The shown totals of the chosen quantity, with and without the chosen services.
     *
     * @param  list<array{totalMinor: int, enteredMinor?: int}>  $services
     * @return array{line: int, compareAt: int|null, withServices: int}
     */
    public function totalsFor(PriceBreakdown $breakdown, ?ShownPrice $sale, array $services): array
    {
        return app(WizardTotals::class)->for($breakdown, $sale, $services, $this->product, app(PriceDisplay::class)->zone());
    }

    /**
     * A net amount as the zone shows it: with VAT added when the zone's prices include VAT (settings and zone decide, never the page).
     */
    public function shown(int $netMinor, ?int $enteredMinor = null): int
    {
        $display = app(PriceDisplay::class);

        return $display->shown($netMinor, $this->product, $display->zone(), $enteredMinor);
    }

    /**
     * An amount `shown` returned (already in the zone's currency) as Money for the price component.
     */
    public function money(int $shownMinor): Money
    {
        $display = app(PriceDisplay::class);

        return $display->money($shownMinor, $display->zone());
    }

    /**
     * Money as text in the page's language, for the prices the page prints.
     */
    public function formatMoney(Money $money): string
    {
        return app(MoneyFormatter::class)->format($money, app()->getLocale());
    }

    /**
     * A length in whole centimetres (the unit the customer types), from the millimetres the catalogue stores.
     */
    public function centimetres(?int $millimetres): int
    {
        return intdiv($millimetres ?? 0, Dimensions::MM_PER_CM);
    }

    public function squareMetres(int $squareMillimetres): float
    {
        return $squareMillimetres / Dimensions::MM2_PER_M2;
    }
}
