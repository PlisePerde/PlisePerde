<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ShownPrice;
use App\Data\Services\ServiceOffer;
use App\Models\Product;
use App\Models\Zone;

/**
 * The totals the product wizard prints for the chosen quantity (FYT-02: the page only formats them): the line, its struck-through
 * line and the line together with the chosen services, all as the zone shows amounts.
 */
final readonly class WizardTotals
{
    public function __construct(private PriceDisplay $display) {}

    /**
     * @param  list<array{totalMinor: int, enteredMinor?: int}>  $services  net totals of the chosen services
     * @return array{line: int, compareAt: int|null, withServices: int}
     */
    public function for(PriceBreakdown $breakdown, ?ShownPrice $sale, array $services, Product $product, ?Zone $zone): array
    {
        $unit = $sale instanceof ShownPrice ? $sale->priceMinor : $this->display->shown($breakdown->unitNetMinor, $product, $zone, $breakdown->enteredUnitMinor);
        $line = $unit * $breakdown->quantity;
        $extra = array_sum(array_map(fn (array $service): int => $this->display->shown($service['totalMinor'], $product, $zone, $service['enteredMinor'] ?? null), $services));

        return ['line' => $line, 'compareAt' => $sale?->compareAtMinor === null ? null : $sale->compareAtMinor * $breakdown->quantity, 'withServices' => $line + $extra];
    }

    /**
     * The net total of one chosen service for the quantity (SHB-14).
     *
     * @return array{totalMinor: int, enteredMinor?: int}
     */
    public function service(ServiceOffer $offer, int $quantity): array
    {
        $times = $offer->perUnit ? $quantity : 1;

        return ['totalMinor' => $offer->unitNetMinor * $times] + ($offer->enteredUnitMinor === null ? [] : ['enteredMinor' => $offer->enteredUnitMinor * $times]);
    }
}
