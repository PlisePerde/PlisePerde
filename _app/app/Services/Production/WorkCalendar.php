<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\ProductionJobStatus;
use App\Services\Cache\RequestMemo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Working days and daily capacity on the local calendar (URT-23). Capacity comes from the weekly template valid on the
 * day; a production holiday sets it to zero. Weekends are days whose template has no capacity.
 */
final readonly class WorkCalendar
{
    public function __construct(private RequestMemo $memo) {}

    public function capacityOn(string $capacityKey, CarbonImmutable $day): int
    {
        $holiday = $this->holidays('affects_production')[$day->toDateString()] ?? null;

        if ($holiday === false) {
            return 0;
        }

        $units = (int) ($this->template($capacityKey, $day)->max_units ?? 0);

        // A half-day holiday keeps half of the day's capacity (rounded down), so the delivery date is not promised on a full day.
        return $holiday === true ? intdiv($units, 2) : $units;
    }

    /**
     * The area limit of the day in mm² (URT-22); 0 when the template sets none. A half-day holiday keeps half of it.
     */
    public function areaCapacityOn(string $capacityKey, CarbonImmutable $day): int
    {
        $holiday = $this->holidays('affects_production')[$day->toDateString()] ?? null;

        if ($holiday === false) {
            return 0;
        }

        $area = (int) ($this->template($capacityKey, $day)->max_area_mm2 ?? 0);

        return $holiday === true ? intdiv($area, 2) : $area;
    }

    /**
     * @return array{units: int, area_mm2: int} what live jobs already put on the day, without the job being planned again
     */
    public function loadOn(CarbonImmutable $day, ?int $exceptJobId = null): array
    {
        $date = $day->toDateString();

        if ($exceptJobId === null) {
            return $this->loadsOfMonth($day)[$date] ?? ['units' => 0, 'area_mm2' => 0];
        }

        return $this->memo->remember('work-calendar:planned:'.$date.':'.$exceptJobId, static function () use ($date, $exceptJobId): array {
            $row = DB::table('production_jobs')->where('scheduled_date', $date)->where('status', '<>', ProductionJobStatus::Cancelled->value)
                ->where('id', '<>', $exceptJobId)
                ->selectRaw('coalesce(sum(capacity_units), 0) as units, coalesce(sum(capacity_area_mm2), 0) as area_mm2')->first();

            return ['units' => (int) ($row->units ?? 0), 'area_mm2' => (int) ($row->area_mm2 ?? 0)];
        });
    }

    /**
     * A delivery date walks over many days, so the days of a month are read together.
     *
     * @return array<string, array{units: int, area_mm2: int}> date => load; a day without a job is absent
     */
    private function loadsOfMonth(CarbonImmutable $day): array
    {
        return $this->memo->remember('work-calendar:loads:'.$day->format('Y-m'), static function () use ($day): array {
            $loads = [];
            $rows = DB::table('production_jobs')->whereBetween('scheduled_date', [$day->startOfMonth()->toDateString(), $day->endOfMonth()->toDateString()])
                ->where('status', '<>', ProductionJobStatus::Cancelled->value)->groupBy('scheduled_date')
                ->selectRaw('scheduled_date, coalesce(sum(capacity_units), 0) as units, coalesce(sum(capacity_area_mm2), 0) as area_mm2')->get();

            foreach ($rows as $row) {
                $loads[substr((string) $row->scheduled_date, 0, 10)] = ['units' => (int) $row->units, 'area_mm2' => (int) $row->area_mm2];
            }

            return $loads;
        });
    }

    public function plannedOn(CarbonImmutable $day): int
    {
        return $this->loadOn($day)['units'];
    }

    private function template(string $capacityKey, CarbonImmutable $day): ?object
    {
        $date = $day->toDateString();

        // The weekly templates of a key are read once per request; a scheduler that walks a year of days asks 365 times.
        $templates = $this->memo->remember('work-calendar:capacity:'.$capacityKey, static fn (): Collection => DB::table('production_capacities')->where('capacity_key', $capacityKey)->orderByDesc('valid_from')->get(['weekday', 'valid_from', 'valid_until', 'max_units', 'max_area_mm2']));

        return $templates->first(static fn (object $template): bool => (int) $template->weekday === $day->dayOfWeekIso
            && $template->valid_from <= $date
            && ($template->valid_until === null || $template->valid_until >= $date));
    }

    /**
     * Shipping and packing run Monday to Friday except shipping holidays.
     */
    public function isShippingDay(CarbonImmutable $day): bool
    {
        return $day->dayOfWeekIso <= 5 && ! $this->isHoliday($day, 'affects_shipping');
    }

    private function isHoliday(CarbonImmutable $day, string $column): bool
    {
        return ($this->holidays($column)[$day->toDateString()] ?? null) === false;
    }

    /**
     * @return array<string, bool> date => true for a half day, false for a full day off
     */
    private function holidays(string $column): array
    {
        // The holiday list is short: one read per request answers every day of a walk over the calendar.
        return $this->memo->remember('work-calendar:holidays:'.$column, static function () use ($column): array {
            $dates = [];

            foreach (DB::table('holidays')->where($column, true)->get(['holiday_date', 'is_half_day']) as $holiday) {
                $date = substr((string) $holiday->holiday_date, 0, 10);
                $dates[$date] = ($dates[$date] ?? true) && (bool) $holiday->is_half_day;
            }

            return $dates;
        });
    }
}
