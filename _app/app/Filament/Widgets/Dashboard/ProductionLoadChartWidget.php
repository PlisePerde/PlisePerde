<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\ProductionJobStatus;
use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Production units due on each day of this shop week (Monday to Sunday). `scheduled_date` is a calendar date of the shop and is
 * compared as such; cancelled jobs are left out and no price or customer is read.
 */
final class ProductionLoadChartWidget extends DashboardCategoryChart
{
    #[\Override]
    protected static ?int $sort = 23;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:ProductionLoadChartWidget');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.charts.production_load.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.charts.production_load.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.production_load.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function cacheVariant(): string
    {
        return app(ShopClock::class)->today();
    }

    protected function categories(): array
    {
        $monday = CarbonImmutable::parse(app(ShopClock::class)->today())->startOfWeek();
        $units = DB::table('production_jobs')->whereBetween('scheduled_date', [$monday->toDateString(), $monday->endOfWeek()->toDateString()])
            ->where('status', '<>', ProductionJobStatus::Cancelled->value)
            ->selectRaw('scheduled_date as day, sum(capacity_units) as total')->groupBy('scheduled_date')->pluck('total', 'day');
        $format = config()->string('regional.day_month_format');
        $week = [];

        for ($day = $monday; $day->lte($monday->endOfWeek()); $day = $day->addDay()) {
            $week[$day->format($format)] = (int) ($units[$day->toDateString()] ?? 0);
        }

        return $week;
    }
}
