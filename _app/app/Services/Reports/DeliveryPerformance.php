<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\ProductionJobStatus;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Two shop-floor ratios of a date range (D-15, ADR-0330).
 *
 * On time: of the orders delivered in the range that carried a promised day, the share delivered on that day or earlier, on the
 * shop's calendar. An order without a promise is left out instead of counting as late.
 *
 * Rework: of the workshop jobs that passed quality control in the range, the share that was sent back to rework at least once
 * (the complement of first-pass yield). A job counts once however often it went back.
 */
final readonly class DeliveryPerformance
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * @return array{delivered: int, on_time: int, passed: int, reworked: int}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->general->timezone;
        $window = [$from->shiftTimezone($timezone)->startOfDay()->utc(), $to->shiftTimezone($timezone)->endOfDay()->utc()];

        return [...$this->deliveries($window, $timezone), ...$this->quality($window)];
    }

    /**
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $window
     * @return array{delivered: int, on_time: int}
     */
    private function deliveries(array $window, string $timezone): array
    {
        $rows = DB::table('order_status_history as h')->join('orders as o', 'o.id', '=', 'h.order_id')
            ->where('h.to_status', 'delivered')->whereBetween('h.occurred_at', $window)->whereNotNull('o.promised_delivery_date')
            ->groupBy('o.id', 'o.promised_delivery_date')
            ->selectRaw('min(h.occurred_at) as delivered_at, o.promised_delivery_date as promised')->get();

        $onTime = $rows->filter(static fn (object $row): bool => CarbonImmutable::parse((string) $row->delivered_at, 'UTC')->setTimezone($timezone)->toDateString() <= substr((string) $row->promised, 0, 10));

        return ['delivered' => $rows->count(), 'on_time' => $onTime->count()];
    }

    /**
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $window
     * @return array{passed: int, reworked: int}
     */
    private function quality(array $window): array
    {
        $passed = DB::table('production_job_events')->where('to_status', ProductionJobStatus::QcPassed->value)->whereBetween('occurred_at', $window)->select('production_job_id');

        return [
            'passed' => (clone $passed)->distinct()->count('production_job_id'),
            'reworked' => DB::table('production_job_events')->where('to_status', ProductionJobStatus::Rework->value)
                ->whereIn('production_job_id', static fn (Builder $query): Builder => $query->fromSub($passed, 'passed')->select('production_job_id'))
                ->distinct()->count('production_job_id'),
        ];
    }
}
