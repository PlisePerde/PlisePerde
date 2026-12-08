<?php

declare(strict_types=1);

namespace App\Services\Production;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * After the capacity templates or the holidays change, marks the not yet started jobs whose planned day no longer holds
 * them "needs replanning" (URT-27). It never moves a plan; jobs that fit again lose the mark.
 */
final readonly class ReplanMarker
{
    public function __construct(private WorkCalendar $calendar) {}

    /**
     * Jobs not yet started that wait for a new day.
     */
    public function waiting(): int
    {
        return DB::table('production_jobs')->whereIn('status', ['queued', 'scheduled'])->whereIn('needs_replanning', [true])->count();
    }

    /**
     * @return int jobs marked
     */
    public function mark(): int
    {
        $capacityKey = config()->string('production.default_capacity_key');
        $marked = 0;
        $days = DB::table('production_jobs')->whereIn('status', ['queued', 'scheduled'])->whereNotNull('scheduled_date')->distinct()->orderBy('scheduled_date')->pluck('scheduled_date');

        foreach ($days as $date) {
            $day = CarbonImmutable::parse((string) $date);
            $units = $this->calendar->capacityOn($capacityKey, $day);
            $area = $this->calendar->areaCapacityOn($capacityKey, $day);
            $load = $this->calendar->loadOn($day);
            $over = $units <= 0 || $load['units'] > $units || ($area > 0 && $load['area_mm2'] > $area);
            $jobs = DB::table('production_jobs')->whereIn('status', ['queued', 'scheduled'])->where('scheduled_date', $date);
            $changed = $jobs->where('needs_replanning', ! $over)->update(['needs_replanning' => $over, 'updated_at' => now()]);
            $marked += $over ? $changed : 0;
        }

        return $marked;
    }
}
