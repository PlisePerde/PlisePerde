<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Per shop day of a range: the checkouts that were started and how many of them ended in a sold order (status "recovered"), so
 * the recovery rate can be drawn as a trend. The attribution of a recovery to a reminder channel stays in {@see AbandonedCartReport}.
 */
final readonly class AbandonedRecoveryTrend
{
    private const int PERCENT = 100;

    public function __construct(private GeneralSettings $general) {}

    /**
     * @return array<string, array{started: int, recovered: int, percent: int}> day (Y-m-d) => figures, every day of the range, oldest first
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->general->timezone;
        $start = $from->shiftTimezone($timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($timezone)->endOfDay()->utc();
        $perDay = [];

        $rows = DB::table('abandoned_checkouts as a')->leftJoin('orders as o', 'o.id', '=', 'a.recovered_order_id')
            ->where('a.created_at', '>=', $start)->where('a.created_at', '<=', $end)->get(['a.created_at', 'a.status', 'o.status as order_status']);

        foreach ($rows as $row) {
            $day = CarbonImmutable::parse((string) $row->created_at, 'UTC')->setTimezone($timezone)->toDateString();
            $perDay[$day] ??= ['started' => 0, 'recovered' => 0];
            $perDay[$day]['started']++;
            $perDay[$day]['recovered'] += $row->status === 'recovered' && in_array($row->order_status, OrderStatus::soldValues(), true) ? 1 : 0;
        }

        $days = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $figures = $perDay[$day->toDateString()] ?? ['started' => 0, 'recovered' => 0];
            $days[$day->toDateString()] = $figures + ['percent' => $figures['started'] === 0 ? 0 : intdiv($figures['recovered'] * self::PERCENT * 2 + $figures['started'], 2 * $figures['started'])];
        }

        return $days;
    }
}
