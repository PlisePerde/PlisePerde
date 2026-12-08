<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\ProductionJobStatus;
use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Capacity, planned load and free units of the coming working days (admin-map `production-schedule`). Only job counts and
 * units are read: nothing about a customer or an amount.
 */
final readonly class ProductionOutlook
{
    public function __construct(private WorkCalendar $calendar, private ShopClock $clock, private DeliveryRisk $risk, private DeliveryEstimator $estimator) {}

    /**
     * @return array<string, array{date: string, capacity: int, planned: int, free: int, jobs: int, late: int, state: string, area_capacity_mm2: int, area_planned_mm2: int, holiday: string|null, used_percent: int}> an area limit of 0 means none keyed by ISO date
     */
    public function days(int $count): array
    {
        $key = config()->string('production.default_capacity_key');
        $today = $this->clock->now()->startOfDay();
        $until = $today->addDays($count - 1)->toDateString();
        $jobs = DB::table('production_jobs')->whereBetween('scheduled_date', [$today->toDateString(), $until])->where('status', '<>', ProductionJobStatus::Cancelled->value)
            ->groupBy('scheduled_date')->selectRaw('scheduled_date, count(*) as jobs')->get()
            ->mapWithKeys(static fn (object $row): array => [substr((string) $row->scheduled_date, 0, 10) => (int) $row->jobs]);
        // Jobs planned after the day the customer was promised, and jobs of orders whose delivery will miss it once shipping is added.
        $lateOrders = $this->risk->lateOrderIds();
        $late = DB::table('production_jobs as j')->join('orders as o', 'o.id', '=', 'j.order_id')->whereBetween('j.scheduled_date', [$today->toDateString(), $until])->where('j.status', '<>', ProductionJobStatus::Cancelled->value)
            ->where(static fn ($risk) => $risk->whereColumn('j.scheduled_date', '>', 'o.promised_delivery_date')->orWhereIn('j.order_id', $lateOrders))
            ->groupBy('j.scheduled_date')->selectRaw('j.scheduled_date as scheduled_date, count(*) as jobs')->get()
            ->mapWithKeys(static fn (object $row): array => [substr((string) $row->scheduled_date, 0, 10) => (int) $row->jobs]);
        $holidays = DB::table('holidays')->whereBetween('holiday_date', [$today->toDateString(), $until.' 23:59:59'])->where('affects_production', true)->get(['holiday_date', 'name'])
            ->mapWithKeys(static fn (object $row): array => [substr((string) $row->holiday_date, 0, 10) => (string) $row->name]);
        $days = [];

        for ($offset = 0; $offset < $count; $offset++) {
            $day = CarbonImmutable::parse($today->toDateString())->addDays($offset);
            $date = $day->toDateString();
            $capacity = $this->calendar->capacityOn($key, $day);
            $planned = $this->calendar->plannedOn($day);
            $areaCapacity = $this->calendar->areaCapacityOn($key, $day);
            $areaPlanned = $this->calendar->loadOn($day)['area_mm2'];
            $days[$date] = [
                'area_capacity_mm2' => $areaCapacity, 'area_planned_mm2' => $areaPlanned,
                'late' => (int) ($late[$date] ?? 0),
                'holiday' => $holidays[$date] ?? null,
                // The fuller of the two limits: a day can be full by area while units remain.
                'used_percent' => max($capacity > 0 ? intdiv($planned * 100, $capacity) : 0, $areaCapacity > 0 ? intdiv($areaPlanned * 100, $areaCapacity) : 0),
                'date' => $date, 'capacity' => $capacity, 'planned' => $planned, 'free' => max(0, $capacity - $planned), 'jobs' => (int) ($jobs[$date] ?? 0),
                'state' => match (true) {
                    // Either limit exceeded is an overload, either limit reached leaves no room (URT-22).
                    // A template without a unit limit judges the day by its area alone.
                    ($planned > $capacity && ($capacity > 0 || $areaCapacity === 0)) || ($areaCapacity > 0 && $areaPlanned > $areaCapacity) => 'over',
                    $capacity === 0 && $areaCapacity === 0 => 'closed',
                    ($capacity > 0 && $planned === $capacity) || ($areaCapacity > 0 && $areaPlanned === $areaCapacity) => 'full',
                    default => 'open',
                },
            ];
        }

        return $days;
    }

    /**
     * The expected arrival window of goods ordered at `$from`: first the production days (Monday to Friday without full
     * production holidays), then the carrier's window counted in shipping days of the same holiday calendar.
     *
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}
     */
    public function arrivalWindow(CarbonImmutable $from, int $productionDays, int $transitMinDays, int $transitMaxDays): array
    {
        $ready = $this->afterProductionDays($from, $productionDays);

        return [
            'earliest' => $this->estimator->addShippingDays($ready, $transitMinDays),
            'latest' => $this->estimator->addShippingDays($ready, $transitMaxDays),
        ];
    }

    private function afterProductionDays(CarbonImmutable $from, int $days): CarbonImmutable
    {
        if ($days <= 0) {
            return $from;
        }

        $closed = DB::table('holidays')->where('affects_production', true)->where('is_half_day', false)->where('holiday_date', '>=', $from->toDateString())->pluck('holiday_date')
            ->mapWithKeys(static fn (mixed $date): array => [substr((string) $date, 0, 10) => true]);
        $day = $from;

        while ($days > 0) {
            $day = $day->addDay();

            if ($day->isWeekday() && ! $closed->has($day->toDateString())) {
                $days--;
            }
        }

        return $day;
    }
}
