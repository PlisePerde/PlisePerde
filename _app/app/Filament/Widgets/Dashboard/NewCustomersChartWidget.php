<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Dashboard\Concerns\ResolvesDashboardPeriod;
use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Models\Customer;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;

/**
 * Customers who signed up per shop day of the dashboard range. A count only: no name, e-mail or phone is read.
 */
final class NewCustomersChartWidget extends DashboardCategoryChart
{
    use ResolvesDashboardPeriod;

    #[\Override]
    protected static ?int $sort = 21;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:NewCustomersChartWidget');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.charts.new_customers.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.charts.new_customers.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.new_customers.series');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function cacheVariant(): string
    {
        return implode(':', array_map(static fn (CarbonImmutable $day): string => $day->toDateString(), $this->period()));
    }

    protected function categories(): array
    {
        [$from, $to] = $this->period();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $timezone = app(GeneralSettings::class)->timezone;
        $perDay = [];

        foreach (Customer::query()->whereBetween('created_at', [$start, $end])->pluck('created_at') as $createdAt) {
            $day = CarbonImmutable::parse($createdAt)->setTimezone($timezone)->toDateString();
            $perDay[$day] = ($perDay[$day] ?? 0) + 1;
        }

        $format = config()->string('regional.date_format');
        $series = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $series[$day->format($format)] = $perDay[$day->toDateString()] ?? 0;
        }

        return $series;
    }
}
