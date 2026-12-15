<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\DashboardSalesFigures;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * W1: orders and turnover of today, the last 7 and the last 30 days, per currency (admin-dashboard-widgets.md §6.1).
 */
final class SalesSummaryWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    #[\Override]
    protected static ?int $sort = 1;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:SalesSummaryWidget', 'view_prices');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.sales.heading');
    }

    protected function getDescription(): string
    {
        return __('admin_dashboard.sales.note');
    }

    /**
     * @return array<string, int>
     */
    #[\Override]
    protected function getColumns(): array
    {
        return ['default' => 2, 'lg' => 3];
    }

    /**
     * The change against the period of the same length before; nothing to compare with when that one sold nothing.
     */
    private function compared(Stat $stat, int $now, int $before): Stat
    {
        if ($before === 0) {
            return $stat->description('—')->color('gray');
        }

        if ($now === $before) {
            return $stat->description((string) __('order_ops.trend.same'))->color('gray');
        }

        $basisPoints = intdiv(abs($now - $before) * 20000 + $before, 2 * $before);
        $up = $now > $before;

        return $stat->description((string) __($up ? 'order_ops.trend.up' : 'order_ops.trend.down', ['percent' => app(MoneyFormatter::class)->percent($basisPoints, app()->getLocale())]))
            ->descriptionIcon($up ? Heroicon::OutlinedArrowTrendingUp : Heroicon::OutlinedArrowTrendingDown)
            ->color($up ? 'success' : 'danger');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $money = app(MoneyFormatter::class);
        $locale = app()->getLocale();
        $link = SalesReport::canAccess() ? SalesReport::getUrl() : null;
        $stats = [];

        $days = ['week' => ['days' => DashboardSalesFigures::WEEK_DAYS], 'month' => ['days' => DashboardSalesFigures::MONTH_DAYS], 'today' => []];

        $summary = app(DashboardSalesFigures::class)->summary();

        foreach ($summary as $currency => $figures) {
            $suffix = ' ('.$currency.')';
            // A count has no currency; it only needs the code when several currencies each have their own count.
            $countSuffix = count($summary) > 1 ? $suffix : '';

            foreach (['today', 'week', 'month'] as $period) {
                $stats[] = $this->compared(Stat::make(__('admin_dashboard.sales.turnover_'.$period, $days[$period]).$suffix, $money->formatMinor($figures[$period]['total_minor'], $currency, $locale))
                    ->chart(collect($figures['spark_total']))
                    ->url($link), $figures[$period]['total_minor'], $figures['previous'][$period]['total_minor']);
                $stats[] = $this->compared(Stat::make(__('admin_dashboard.sales.orders_'.$period, $days[$period]).$countSuffix, (string) $figures[$period]['count'])
                    ->chart(collect($figures['spark_count']))
                    ->url($link), $figures[$period]['count'], $figures['previous'][$period]['count']);
                $stats[] = Stat::make(__('admin_dashboard.sales.average_'.$period, $days[$period]).$suffix, $money->formatMinor(DashboardSalesFigures::averageMinor($figures[$period]['total_minor'], $figures[$period]['count']), $currency, $locale))->url($link);
            }
        }

        return $stats;
    }
}
