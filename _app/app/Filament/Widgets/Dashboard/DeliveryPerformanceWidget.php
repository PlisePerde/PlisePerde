<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Concerns\ResolvesDashboardPeriod;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\DeliveryPerformance;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * On-time delivery and rework rate of the dashboard's date range (D-15). No name and no amount is read.
 */
final class DeliveryPerformanceWidget extends StatsOverviewWidget
{
    use ResolvesDashboardPeriod;
    use ShowsStatsFailure;

    #[\Override]
    protected static ?int $sort = 8;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:DeliveryPerformanceWidget');
    }

    protected function getHeading(): string
    {
        return __('delivery_performance.heading');
    }

    protected function getColumns(): int
    {
        return 2;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $figures = app(DeliveryPerformance::class)->between(...$this->period());

        return [
            $this->ratio('on_time', $figures['on_time'], $figures['delivered']),
            $this->ratio('rework', $figures['reworked'], $figures['passed']),
        ];
    }

    private function ratio(string $key, int $part, int $whole): Stat
    {
        // With nothing to divide by there is no rate; a zero would read as a bad or a perfect month.
        $value = $whole === 0 ? '—' : app(MoneyFormatter::class)->percent(intdiv($part * 10000, $whole), app()->getLocale());

        return Stat::make(__('delivery_performance.'.$key), $value)->description(__('delivery_performance.'.$key.'_help', ['part' => $part, 'whole' => $whole]));
    }
}
