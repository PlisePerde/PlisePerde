<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\ShopClock;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Confirmed visits on each of the coming days (today and the look-ahead of the appointments widget), counted on the shop's calendar.
 * Counts only: no customer, phone or address is read.
 */
final class AppointmentLoadChartWidget extends DashboardCategoryChart
{
    #[\Override]
    protected static ?int $sort = 26;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:AppointmentLoadChartWidget');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.charts.appointment_load.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.charts.appointment_load.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.appointment_load.series');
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
        $timezone = app(GeneralSettings::class)->timezone;
        $first = CarbonImmutable::parse(app(ShopClock::class)->today(), $timezone);
        $last = $first->addDays(config()->integer('dashboard.appointments_horizon_days'));
        $perDay = [];

        $starts = DB::table('appointments')->whereIn('status', config()->array('appointments.busy_statuses'))
            ->whereBetween('scheduled_start_at', [$first->startOfDay()->utc(), $last->endOfDay()->utc()])->pluck('scheduled_start_at');

        foreach ($starts as $start) {
            $day = CarbonImmutable::parse($start, 'UTC')->setTimezone($timezone)->toDateString();
            $perDay[$day] = ($perDay[$day] ?? 0) + 1;
        }

        $format = config()->string('regional.day_month_format');
        $series = [];

        for ($day = $first; $day->lte($last); $day = $day->addDay()) {
            $series[$day->format($format)] = $perDay[$day->toDateString()] ?? 0;
        }

        return $series;
    }
}
