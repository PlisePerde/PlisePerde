<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The weekdays the workshop produces on, as schema.org names: the days that have capacity in the weekly templates valid today
 * (the capacity screen of the panel). Without any template the working week is Monday to Friday. Search engines read them as
 * the "business days" of a handling time.
 */
final readonly class WorkingWeekdays
{
    /** @var array<int, string> ISO weekday number => schema.org DayOfWeek */
    private const array NAMES = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    public function __construct(private GeneralSettings $general) {}

    /**
     * @return list<string>
     */
    public function names(): array
    {
        $today = CarbonImmutable::now($this->general->timezone)->toDateString();

        /** @var list<int|string> $days */
        $days = DB::table('production_capacities')
            ->where('max_units', '>', 0)
            ->where('valid_from', '<=', $today)
            ->where(static fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today))
            ->distinct()->orderBy('weekday')->pluck('weekday')->all();

        $numbers = $days === [] ? [1, 2, 3, 4, 5] : array_map('intval', $days);

        return array_values(array_filter(array_map(static fn (int $day): ?string => self::NAMES[$day] ?? null, $numbers)));
    }
}
