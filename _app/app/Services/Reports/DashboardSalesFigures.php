<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\SalesDateBasis;
use App\Services\Localization\ShopClock;
use App\Services\Regions\BaseCurrency;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * The sales figures of the dashboard (today, last 7 days, last 30 days) and the daily series of its trend chart. Everything is read
 * through {@see SalesReport}, so the dashboard shows the same numbers as the sales report page; amounts stay per currency and are
 * never added across currencies (ADR-0009).
 */
final readonly class DashboardSalesFigures
{
    public const int WEEK_DAYS = 7;

    public const int MONTH_DAYS = 30;

    public function __construct(
        private SalesReport $sales,
        private ReportMemo $memo,
        private ShopClock $clock,
        private BaseCurrency $baseCurrency,
    ) {}

    /**
     * Figures per currency, the base currency first (it is listed even without a sale).
     *
     * @return array<string, array{today: array{count: int, total_minor: int}, week: array{count: int, total_minor: int}, month: array{count: int, total_minor: int}, previous: array{today: array{count: int, total_minor: int}, week: array{count: int, total_minor: int}, month: array{count: int, total_minor: int}}, average_minor: int, spark_count: list<int>, spark_total: list<int>}>
     */
    public function summary(): array
    {
        $today = $this->clock->today();

        return Cache::remember('dashboard:sales:'.$today, config()->integer('dashboard.cache_seconds.sales'), fn (): array => $this->compute($today));
    }

    /**
     * @return array{currencies: array<string, array{count: int, total_minor: int, tax_minor: int, discount_minor: int, shipping_minor: int, average_minor: int, refund_minor: int, net_minor: int, daily: array<string, array{count: int, total_minor: int}>}>, by_status: array<string, int>}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        // Turnover is born when the payment is approved, not when the order was created: a bank transfer paid days later counts on
        // the day the money was approved, and an order that is still waiting for its payment counts nowhere (TD-046).
        return $this->memo->remember('sales|payment|'.$from->toDateString().'|'.$to->toDateString(), fn (): array => $this->sales->between($from, $to, withRefunds: false, basis: SalesDateBasis::PaymentApproval));
    }

    /**
     * The average basket of a window in minor units, rounded half up like the sales report; zero without a sale.
     */
    public static function averageMinor(int $totalMinor, int $count): int
    {
        return $count === 0 ? 0 : intdiv($totalMinor * 2 + $count, 2 * $count);
    }

    /**
     * @return array<string, array{today: array{count: int, total_minor: int}, week: array{count: int, total_minor: int}, month: array{count: int, total_minor: int}, previous: array{today: array{count: int, total_minor: int}, week: array{count: int, total_minor: int}, month: array{count: int, total_minor: int}}, average_minor: int, spark_count: list<int>, spark_total: list<int>}>
     */
    private function compute(string $today): array
    {
        $end = CarbonImmutable::parse($today);
        // Twice the longest window in one read, so every period has the one before it to compare with.
        $report = $this->between($end->subDays(2 * self::MONTH_DAYS - 1), $end);
        $currencies = array_keys($report['currencies']);
        $base = $this->baseCurrency->code();
        $order = in_array($base, $currencies, true) ? $currencies : [$base, ...$currencies];
        usort($order, static fn (string $a, string $b): int => [$a !== $base, $a] <=> [$b !== $base, $b]);
        $figures = [];

        foreach ($order as $currency) {
            $daily = $report['currencies'][$currency]['daily'] ?? [];
            $sparkCount = [];
            $sparkTotal = [];

            for ($back = self::WEEK_DAYS - 1; $back >= 0; $back--) {
                $day = $daily[$end->subDays($back)->toDateString()] ?? ['count' => 0, 'total_minor' => 0];
                $sparkCount[] = $day['count'];
                $sparkTotal[] = $day['total_minor'];
            }

            $month = $this->window($daily, $end, self::MONTH_DAYS);

            $figures[$currency] = [
                'today' => $daily[$today] ?? ['count' => 0, 'total_minor' => 0],
                'week' => ['count' => array_sum($sparkCount), 'total_minor' => array_sum($sparkTotal)],
                'month' => $month,
                'previous' => [
                    'today' => $this->window($daily, $end->subDay(), 1),
                    'week' => $this->window($daily, $end->subDays(self::WEEK_DAYS), self::WEEK_DAYS),
                    'month' => $this->window($daily, $end->subDays(self::MONTH_DAYS), self::MONTH_DAYS),
                ],
                'average_minor' => self::averageMinor($month['total_minor'], $month['count']),
                'spark_count' => $sparkCount,
                'spark_total' => $sparkTotal,
            ];
        }

        return $figures;
    }

    /**
     * Orders and turnover of the `$days` days that end on `$end`.
     *
     * @param  array<string, array{count: int, total_minor: int}>  $daily
     * @return array{count: int, total_minor: int}
     */
    private function window(array $daily, CarbonImmutable $end, int $days): array
    {
        $sum = ['count' => 0, 'total_minor' => 0];

        for ($back = 0; $back < $days; $back++) {
            $day = $daily[$end->subDays($back)->toDateString()] ?? null;
            $sum['count'] += $day['count'] ?? 0;
            $sum['total_minor'] += $day['total_minor'] ?? 0;
        }

        return $sum;
    }
}
