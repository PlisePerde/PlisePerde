<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Pages\ProductionSchedule;
use App\Filament\Widgets\Lists\Support\ListGroupedChart;
use App\Services\Localization\ShopClock;
use App\Services\Production\ProductionOutlook;
use Carbon\CarbonImmutable;

/**
 * The capacity and the planned production units of each coming day of the schedule (the horizon of the page), in units.
 */
final class ProductionCapacityChartWidget extends ListGroupedChart
{
    protected static function listAllowed(): bool
    {
        return ProductionSchedule::canAccess();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.capacity.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.capacity.empty');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function cacheVariant(): string
    {
        return app(ShopClock::class)->today();
    }

    protected function groups(): array
    {
        $format = config()->string('regional.day_month_format');
        $capacity = [];
        $planned = [];

        foreach (app(ProductionOutlook::class)->days(config()->integer('production.schedule_days')) as $day) {
            $label = CarbonImmutable::parse($day['date'])->format($format);
            $capacity[$label] = $day['capacity'];
            $planned[$label] = $day['planned'];
        }

        return [(string) __('admin_dashboard.lists.capacity.capacity') => $capacity, (string) __('admin_dashboard.lists.capacity.planned') => $planned];
    }
}
