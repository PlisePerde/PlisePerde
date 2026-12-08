<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use Illuminate\Support\Facades\DB;

/**
 * The production calendar knows the public holidays of a year only when someone entered them (seeding.md: holidays are never
 * invented). From the configured month on, a missing next year is reported; the current year is checked all year.
 */
final class HolidayCalendarCheck implements ReconciliationCheck
{
    public const string KEY = 'holiday_calendar';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $years = [(int) now()->year];

        if ((int) now()->month >= config()->integer('reconciliation.next_year_holidays_from_month')) {
            $years[] = (int) now()->year + 1;
        }

        $differences = [];

        foreach ($years as $year) {
            if (! DB::table('holidays')->where('kind', 'public')->whereBetween('holiday_date', [$year.'-01-01', $year.'-12-31'])->exists()) {
                $differences[] = new Difference('year:'.$year, 'no_public_holidays', null, 0);
            }
        }

        return $differences;
    }
}
