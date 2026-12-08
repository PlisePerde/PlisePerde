<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sold orders per shop day of the last weeks, above the order list. A count only: no amount, no person.
 */
final class OrdersDailyChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return OrderResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.orders_daily.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.orders_daily.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.orders_daily.series');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function categories(): array
    {
        [$from, $to] = $this->listPeriod();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $timezone = app(GeneralSettings::class)->timezone;
        $perDay = [];

        foreach (DB::table('orders')->whereBetween('created_at', [$start, $end])->whereIn('status', OrderStatus::soldValues())->pluck('created_at') as $createdAt) {
            $day = CarbonImmutable::parse((string) $createdAt, 'UTC')->setTimezone($timezone)->toDateString();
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
