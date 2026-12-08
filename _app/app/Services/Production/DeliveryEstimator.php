<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Settings\ProductionSettings;
use Carbon\CarbonImmutable;

/**
 * Delivery range = production end day + packing days + the carrier's transit days, counted in shipping days (URT-28).
 * One service feeds the product page, cart, checkout and the contract so they always show the same dates (MSF-26).
 */
final readonly class DeliveryEstimator
{
    public function __construct(private WorkCalendar $calendar, private ProductionSettings $production) {}

    /**
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}
     */
    public function estimate(CarbonImmutable $productionEnd, int $transitMinDays, int $transitMaxDays): array
    {
        $packed = $this->addShippingDays($productionEnd, (int) $this->production->packing_days);

        return ['earliest' => $this->addShippingDays($packed, $transitMinDays), 'latest' => $this->addShippingDays($packed, $transitMaxDays)];
    }

    /**
     * The range for goods that are already on the shelf: they are ready on the first shipping day from `$readyOn`, then packing and
     * transit follow like for a made-to-measure order.
     *
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}
     */
    public function estimateFromStock(CarbonImmutable $readyOn, int $transitMinDays, int $transitMaxDays): array
    {
        $ready = $readyOn;

        while (! $this->calendar->isShippingDay($ready)) {
            $ready = $ready->addDay();
        }

        return $this->estimate($ready, $transitMinDays, $transitMaxDays);
    }

    /**
     * The shipping day that lies `$days` shipping days after `$from`.
     */
    public function addShippingDays(CarbonImmutable $from, int $days): CarbonImmutable
    {
        $day = $from;

        while ($days > 0) {
            $day = $day->addDay();

            if ($this->calendar->isShippingDay($day)) {
                $days--;
            }
        }

        return $day;
    }
}
