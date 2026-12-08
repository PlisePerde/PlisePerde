<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * The weekly capacity in force today; a weekday without a row is a day on which nothing is planned.
 */
final readonly class CapacityWeek
{
    public function __construct(private ShopClock $clock) {}

    /**
     * @return list<int> ISO weekdays (1 = Monday) with no row in force today
     */
    public function missingDays(string $capacityKey): array
    {
        $today = $this->clock->today();
        $covered = DB::table('production_capacities')->where('capacity_key', $capacityKey)->where('valid_from', '<=', $today)
            ->where(static fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today))
            ->pluck('weekday')->map(static fn (mixed $day): int => (int) $day)->all();

        return array_values(array_diff(range(1, 7), $covered));
    }
}
