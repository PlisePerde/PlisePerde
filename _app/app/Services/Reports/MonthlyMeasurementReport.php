<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Services\Backup\Health\BackupHealthChecker;
use App\Services\Backup\Restore\RehearsalLog;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The monthly measurement report (T-5.1.01, M15): Core Web Vitals against their targets, conversion, searches without results,
 * payments whose result is still unknown, and the state of the backups and the last restore rehearsal. A month is compared with
 * the median of the months before it (T-5.1.02); the report only reads, it changes nothing.
 */
final readonly class MonthlyMeasurementReport
{
    private const string UTC = 'UTC';

    public function __construct(private BackupHealthChecker $backups, private RehearsalLog $rehearsals, private GeneralSettings $general, private BusinessMetrics $business) {}

    /**
     * @return array<string, mixed>
     */
    public function build(CarbonImmutable $month): array
    {
        // A month is a month of the shop's wall clock, like every other report; the rows are stored in UTC.
        $local = $month->shiftTimezone($this->general->timezone)->startOfMonth();
        $from = $local->utc();
        $to = $local->addMonth()->utc();

        $conversion = $this->conversion($from, $to);
        $previous = $this->previousConversions($local);
        $searches = $this->searches($from, $to);

        return [
            'month' => $local->format('Y-m'),
            'generated_at' => CarbonImmutable::now(self::UTC)->toIso8601String(),
            'web_vitals' => $this->webVitals($from, $to),
            // Without a month to compare with there is no verdict: both fields stay empty (ADR-0061).
            'conversion' => $conversion + ['previous_median_rate' => $previous === [] ? null : $this->median($previous), 'not_below_previous' => $previous === [] ? null : $conversion['rate'] >= $this->median($previous)],
            'business' => $this->businessMeasures($local),
            'searches' => $searches,
            'payments' => $this->payments($from, $to),
            'backups' => $this->backupState(),
        ];
    }

    /**
     * The business measures of vision.md §6.2, each beside the median of the months before it. Abandonment is judged the other
     * way round: it must not rise.
     *
     * @return array<string, mixed>
     */
    private function businessMeasures(CarbonImmutable $localStart): array
    {
        [$from, $to] = [$localStart->utc(), $localStart->addMonth()->utc()];
        $sample = $this->business->sampleToOrder($from, $to);
        $abandonment = $this->business->checkoutAbandonment($from, $to);
        $b2b = $this->business->b2bShare($from, $to);
        $sampleHistory = [];
        $abandonmentHistory = [];

        for ($back = 1; $back <= config()->integer('success_metrics.relative_window_months'); $back++) {
            $start = $localStart->subMonthsNoOverflow($back);
            $sampleHistory[] = $this->business->sampleToOrder($start->utc(), $start->addMonth()->utc())['rate_bp'];
            $abandonmentHistory[] = $this->business->checkoutAbandonment($start->utc(), $start->addMonth()->utc())['rate_bp'];
        }

        return [
            'sample_to_order' => $sample + $this->judge($sample['rate_bp'], $sampleHistory, higherIsBetter: true),
            'checkout_abandonment' => $abandonment + $this->judge($abandonment['rate_bp'], $abandonmentHistory, higherIsBetter: false),
            'average_order' => $this->business->averageOrder($from, $to),
            'b2b_share_bp' => $b2b,
        ];
    }

    /**
     * @param  list<int|null>  $history
     * @return array{previous_median_bp: int|float|null, not_worse_than_previous: bool|null}
     */
    private function judge(?int $value, array $history, bool $higherIsBetter): array
    {
        $known = array_values(array_filter($history, static fn (?int $month): bool => $month !== null));
        $median = $known === [] ? null : $this->median($known);
        $verdict = $value === null || $median === null ? null : ($higherIsBetter ? $value >= $median : $value <= $median);

        return ['previous_median_bp' => $median, 'not_worse_than_previous' => $verdict];
    }

    /**
     * @return array<string, array{samples: int, p75: int|null, target: int, within_target: bool|null}>
     */
    private function webVitals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $result = [];

        foreach (config()->array('success_metrics.web_vitals_p75') as $metric => $target) {
            $query = fn () => DB::table('web_vitals_samples')->where('metric', $metric)->where('created_at', '>=', $from)->where('created_at', '<', $to);
            $count = $query()->count();
            $p75 = $count === 0 ? null : (int) $query()->orderBy('value_milli')->offset((int) ceil($count * 0.75) - 1)->limit(1)->value('value_milli');
            $result[(string) $metric] = ['samples' => $count, 'p75' => $p75, 'target' => (int) $target, 'within_target' => $p75 === null ? null : $p75 <= (int) $target];
        }

        return $result;
    }

    /**
     * @return array{carts: int, orders: int, rate: float}
     */
    private function conversion(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $carts = DB::table('carts')->where('created_at', '>=', $from)->where('created_at', '<', $to)->count();
        $orders = DB::table('orders')->whereNotNull('placed_at')->where('placed_at', '>=', $from)->where('placed_at', '<', $to)->count();

        return ['carts' => $carts, 'orders' => $orders, 'rate' => $carts === 0 ? 0.0 : round($orders / $carts, 4)];
    }

    /**
     * @return list<float>
     */
    private function previousConversions(CarbonImmutable $localStart): array
    {
        $rates = [];

        for ($back = 1; $back <= config()->integer('success_metrics.relative_window_months'); $back++) {
            $start = $localStart->subMonthsNoOverflow($back);
            $conversion = $this->conversion($start->utc(), $start->addMonth()->utc());

            if ($conversion['carts'] > 0) {
                $rates[] = $conversion['rate'];
            }
        }

        return $rates;
    }

    /**
     * @param  non-empty-list<int|float>  $values
     */
    private function median(array $values): float
    {
        sort($values);
        $middle = intdiv(count($values), 2);

        return count($values) % 2 === 1 ? $values[$middle] : round(($values[$middle - 1] + $values[$middle]) / 2, 4);
    }

    /**
     * @return array{total: int, without_results: int, top_without_results: list<array{query: string, count: int}>}
     */
    private function searches(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $base = fn () => DB::table('search_queries')->where('searched_at', '>=', $from)->where('searched_at', '<', $to);
        $top = $base()->where('result_count', 0)->selectRaw('query_folded, count(*) as total')->groupBy('query_folded')->orderByDesc('total')->orderBy('query_folded')
            ->limit(config()->integer('success_metrics.top_zero_result_queries'))->get();

        return [
            'total' => $base()->count(),
            'without_results' => $base()->where('result_count', 0)->count(),
            'top_without_results' => array_values($top->map(static fn (object $row): array => ['query' => (string) $row->query_folded, 'count' => (int) $row->total])->all()),
        ];
    }

    /**
     * @return array{unknown_now: int, unknown_opened_in_month: int}
     */
    private function payments(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [
            'unknown_now' => DB::table('payment_attempts')->where('status', 'unknown')->count(),
            'unknown_opened_in_month' => DB::table('payment_attempts')->where('status', 'unknown')->where('created_at', '>=', $from)->where('created_at', '<', $to)->count(),
        ];
    }

    /**
     * @return array{healthy: bool, issues: list<string>, last_restore_rehearsal: string|null}
     */
    private function backupState(): array
    {
        $health = $this->backups->check();

        return [
            'healthy' => $health->healthy(),
            'issues' => $health->issueLines(),
            'last_restore_rehearsal' => $this->rehearsals->last()?->toDateString(),
        ];
    }
}
