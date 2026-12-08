<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Exceptions\Production\CapacityWeekException;
use App\Models\ProductionCapacity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A new weekly template from one day on (docs/06-panels/blueprints/admin-work-calendar.md, AR-03): the rows in force are
 * closed the day before and seven new ones opened, all in one transaction.
 */
final readonly class NewCapacityWeek
{
    /**
     * @param  array<int, array{units: int, area_mm2: int}>  $days  ISO weekday => limits
     */
    public function open(string $capacityKey, string $from, array $days): void
    {
        $before = CarbonImmutable::parse($from)->subDay()->toDateString();

        DB::transaction(static function () use ($capacityKey, $from, $before, $days): void {
            if (ProductionCapacity::query()->where('capacity_key', $capacityKey)->where('valid_from', '>=', $from)->lockForUpdate()->exists()) {
                throw new CapacityWeekException;
            }

            ProductionCapacity::query()->where('capacity_key', $capacityKey)
                ->where(static fn (Builder $query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $from))
                ->lockForUpdate()->get()
                ->each(static fn (ProductionCapacity $row) => $row->forceFill(['valid_until' => $before])->save());

            foreach ($days as $weekday => $limits) {
                ProductionCapacity::query()->create(['capacity_key' => $capacityKey, 'weekday' => $weekday, 'max_units' => $limits['units'], 'max_area_mm2' => $limits['area_mm2'], 'valid_from' => $from, 'valid_until' => null]);
            }
        });
    }
}
