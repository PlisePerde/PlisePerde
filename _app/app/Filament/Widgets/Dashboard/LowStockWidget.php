<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\MaterialShortageStatus;
use App\Enums\StockAlertLevel;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\MaterialShortages\MaterialShortageResource;
use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Settings\AutomationSettings;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * W5: how many materials are low or critical and how many order lines wait for material (admin-dashboard-widgets.md §6.6). The stock
 * alert job opens and resolves the alerts; this widget only counts the active ones and never recalculates a level. No cost or supplier
 * price is read (ADM-13).
 */
final class LowStockWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    private const string UNSEEN = 'open';

    #[\Override]
    protected static ?int $sort = 6;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:LowStockWidget');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.stock.heading');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $levels = DB::table('stock_alerts')->whereNotNull('active_key')
            ->selectRaw('level, count(*) as total, coalesce(sum(case when status = ? then 1 else 0 end), 0) as unseen', [self::UNSEEN])
            ->groupBy('level')->get()->keyBy('level');

        $stats = $levels->isEmpty() && ! $this->hasThreshold()
            ? [Stat::make(__('admin_dashboard.stock.no_threshold'), '—')->color('gray')->url(MaterialResource::canViewAny() ? MaterialResource::getUrl('index') : null)]
            : $this->levelStats($levels);

        // A material shortage opens without any threshold, so its card never depends on one.
        if (DashboardWidgetAccess::allows('ViewAny:MaterialShortage')) {
            $open = DB::table('material_shortages')->where('status', MaterialShortageStatus::Open->value)->count();
            $stats[] = Stat::make(__('admin_dashboard.stock.shortages'), (string) $open)
                ->color($open > 0 ? 'warning' : 'gray')
                ->url(MaterialShortageResource::getUrl('index'));
        }

        return $stats;
    }

    /**
     * @param  Collection<int|string, \stdClass>  $levels  active alerts per level
     * @return list<Stat>
     */
    private function levelStats(Collection $levels): array
    {
        $link = StockAlertResource::canViewAny() ? StockAlertResource::getUrl('index') : null;
        $stats = [];

        foreach ([StockAlertLevel::Critical->value => 'danger', StockAlertLevel::Low->value => 'warning'] as $level => $color) {
            $row = $levels->get($level);
            $stats[] = Stat::make(__('admin_dashboard.stock.'.$level), (string) (int) ($row->total ?? 0))
                ->description(__('admin_dashboard.stock.unseen', ['count' => (int) ($row->unseen ?? 0)]))
                ->color((int) ($row->total ?? 0) > 0 ? $color : 'gray')
                ->url($link);
        }

        return $stats;
    }

    /**
     * Without any threshold no alert can ever open: the widget says so instead of showing a calm zero.
     */
    private function hasThreshold(): bool
    {
        return app(AutomationSettings::class)->low_stock_threshold !== null
            || DB::table('materials')->whereNotNull('low_stock_threshold_qty')->exists();
    }
}
