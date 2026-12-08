<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Production\ProductionPlan;
use App\Exceptions\Production\SchedulingException;
use App\Settings\GeneralSettings;
use App\Settings\ProductionSettings;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * "First available day" placement (URT-22, URT-24, URT-25): planning starts on the paid day, or the next day when the payment
 * came after the daily cut-off; a load larger than one day's remaining capacity spills into consecutive working days. `notBefore` holds the start back
 * to a later day (a requested delivery date, URT-31).
 */
final readonly class ProductionScheduler
{
    private const int HORIZON_DAYS = 365;

    public function __construct(private WorkCalendar $calendar, private ProductionSettings $production, private GeneralSettings $general) {}

    /**
     * @param  int  $areaMm2  area of the whole load; a day whose template sets an area limit also caps the load by it (URT-22)
     * @param  int|null  $exceptJobId  a job being planned again, whose present place does not count
     */
    public function plan(int $units, DateTimeInterface $paidAt, ?string $capacityKey = null, ?CarbonImmutable $notBefore = null, int $areaMm2 = 0, ?int $exceptJobId = null): ProductionPlan
    {
        $capacityKey ??= config()->string('production.default_capacity_key');
        $local = CarbonImmutable::instance($paidAt)->setTimezone($this->general->timezone);
        $day = $local->startOfDay();

        if ($this->afterCutoff($local)) {
            $day = $day->addDay();
        }

        if ($notBefore instanceof CarbonImmutable && $notBefore->startOfDay()->greaterThan($day)) {
            $day = $notBefore->startOfDay();
        }

        $left = $units;
        $unitArea = $units > 0 ? intdiv($areaMm2 + $units - 1, $units) : 0;
        $allocations = [];
        $start = null;

        for ($i = 0; $i < self::HORIZON_DAYS && $left > 0; $i++, $day = $day->addDay()) {
            $capacity = $this->calendar->capacityOn($capacityKey, $day);

            if ($capacity <= 0) {
                continue;
            }

            $load = $this->calendar->loadOn($day, $exceptJobId);
            $remaining = min($capacity - $load['units'], $this->unitsThatFit($this->calendar->areaCapacityOn($capacityKey, $day), $load['area_mm2'], $unitArea));

            if ($remaining <= 0) {
                continue;
            }

            $take = min($remaining, $left);
            $allocations[$day->toDateString()] = $take;
            $start ??= $day;
            $left -= $take;
            $end = $day;
        }

        if ($left > 0 || $start === null || ! isset($end)) {
            throw SchedulingException::noCapacity($capacityKey);
        }

        return new ProductionPlan($start, $end, $allocations);
    }

    private function unitsThatFit(int $areaLimit, int $plannedArea, int $unitArea): int
    {
        if ($areaLimit <= 0 || $unitArea <= 0) {
            return PHP_INT_MAX;
        }

        // A single curtain larger than a whole day's area still gets an empty day, or it could never be planned.
        if ($unitArea > $areaLimit) {
            return $plannedArea === 0 ? 1 : 0;
        }

        return intdiv(max(0, $areaLimit - $plannedArea), $unitArea);
    }

    private function afterCutoff(CarbonImmutable $local): bool
    {
        $cutoff = $this->production->daily_cutoff_time;

        return $cutoff !== null && $local->format('H:i') > $cutoff;
    }
}
