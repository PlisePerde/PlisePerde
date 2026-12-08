<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Filament\Widgets\DashboardWidgetAccess;
use Illuminate\Support\Facades\DB;

/**
 * Materials with an open stock alert, a bar per alert level. The alert job owns the levels; this chart only counts the active alerts
 * and reads no cost or supplier price.
 */
final class CriticalStockChartWidget extends DashboardCategoryChart
{
    #[\Override]
    protected static ?int $sort = 22;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:CriticalStockChartWidget');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.charts.critical_stock.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.charts.critical_stock.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.critical_stock.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function categories(): array
    {
        $levels = [];

        $rows = DB::table('stock_alerts')->whereNotNull('active_key')->selectRaw('level, count(*) as total')->groupBy('level')->orderByDesc('total')->orderBy('level')->get();

        foreach ($rows as $row) {
            $levels[(string) __('admin_dashboard.stock.'.$row->level)] = (int) $row->total;
        }

        return $levels;
    }
}
