<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Production\ProductionPlan;
use App\Exceptions\Production\SchedulingException;
use App\Models\Order;
use App\Settings\ProductionSettings;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Throwable;

/**
 * The customer's own, later delivery day (URT-30, URT-31, ADR 0130). It only exists while `production.align_to_requested_date`
 * is on: a date before the earliest estimate is never accepted, and a later one holds the production plan back so the order
 * is produced just in time instead of at the first free day.
 */
final readonly class RequestedDelivery
{
    public function __construct(private ProductionSettings $production, private ProductionScheduler $scheduler, private DeliveryDateEstimator $estimator, private WorkCalendar $calendar) {}

    public function enabled(): bool
    {
        return $this->production->align_to_requested_date;
    }

    /**
     * The day to store on the order: null when the option is off, the text is no date, or the day is before the earliest estimate (URT-30).
     */
    public function accept(?string $date, ?CarbonImmutable $earliest): ?CarbonImmutable
    {
        if (! $this->enabled() || $date === null || $date === '' || ! $earliest instanceof CarbonImmutable) {
            return null;
        }

        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (Throwable) {
            return null;
        }

        return $day instanceof CarbonImmutable && $day->format('Y-m-d') === $date && $day->greaterThanOrEqualTo($earliest->startOfDay()) ? $day : null;
    }

    /**
     * The plan of one job: the first-free-day plan, held back to the latest start that still ends in time for the requested day.
     * Falls back to the first-free-day plan whenever the held-back plan would end later than the day allows.
     */
    public function plan(Order $order, int $units, DateTimeInterface $readyAt, int $areaMm2 = 0, ?int $exceptJobId = null): ProductionPlan
    {
        $earliest = $this->scheduler->plan($units, $readyAt, areaMm2: $areaMm2, exceptJobId: $exceptJobId);
        $requested = $order->getAttribute('requested_delivery_date');

        if (! $this->enabled() || $requested === null) {
            return $earliest;
        }

        $transit = $this->estimator->transitDays((int) $order->zone_id, $order->getAttribute('carrier_code'));

        if ($transit === null || $this->production->packing_days === null) {
            return $earliest;
        }

        $targetEnd = $this->shippingDaysBefore(CarbonImmutable::parse((string) $requested), $this->production->packing_days + $transit['max']);

        if ($targetEnd->lessThanOrEqualTo($earliest->end)) {
            return $earliest;
        }

        $notBefore = $this->workingDaysBefore($targetEnd, count($earliest->allocations) - 1);

        try {
            $held = $this->scheduler->plan($units, $readyAt, null, $notBefore, $areaMm2, $exceptJobId);
        } catch (SchedulingException) {
            return $earliest;
        }

        return $held->end->lessThanOrEqualTo($targetEnd) ? $held : $earliest;
    }

    private function shippingDaysBefore(CarbonImmutable $from, int $days): CarbonImmutable
    {
        $day = $from;

        while ($days > 0) {
            $day = $day->subDay();

            if ($this->calendar->isShippingDay($day)) {
                $days--;
            }
        }

        return $day;
    }

    private function workingDaysBefore(CarbonImmutable $from, int $days): CarbonImmutable
    {
        $day = $from;

        while ($days > 0) {
            $day = $day->subDay();

            if ($this->calendar->capacityOn(config()->string('production.default_capacity_key'), $day) > 0) {
                $days--;
            }
        }

        return $day;
    }
}
