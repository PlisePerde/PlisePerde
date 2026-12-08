<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Dashboard\Concerns\ResolvesDashboardPeriod;
use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Filament\Widgets\DashboardWidgetAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Orders of the dashboard range by status as a doughnut (the five biggest statuses, the rest as "other"). Counts only: no amount, no person.
 */
final class OrderStatusChartWidget extends DashboardCategoryChart
{
    use ResolvesDashboardPeriod;

    #[\Override]
    protected static ?int $sort = 20;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:OrderStatusChartWidget');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.charts.order_status.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.charts.order_status.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.order_status.series');
    }

    protected function chartType(): string
    {
        return 'doughnut';
    }

    protected function cacheVariant(): string
    {
        return implode(':', array_map(static fn (CarbonImmutable $day): string => $day->toDateString(), $this->period()));
    }

    protected function categories(): array
    {
        [$from, $to] = $this->period();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $counts = [];

        $rows = DB::table('orders')->whereBetween('created_at', [$start, $end])
            ->selectRaw('status, count(*) as total')->groupBy('status')->orderByDesc('total')->orderBy('status')->get();

        foreach ($rows as $row) {
            $counts[(string) __('admin.orders.statuses.'.$row->status)] = (int) $row->total;
        }

        return $counts;
    }
}
