<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Pages\AbandonedCartReport as AbandonedCartReportPage;
use App\Filament\Widgets\Dashboard\Concerns\ResolvesDashboardPeriod;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\AbandonedCartReport;
use App\Services\Reports\ReportMemo;
use App\Settings\AutomationSettings;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

/**
 * W12: how many abandoned checkouts the reminder series brought back in the chosen range (admin-dashboard-widgets.md §6.13, K-02).
 * The figures come from the report service, so they match the report page. Without an attribution window nothing can be called
 * "recovered", so the widget says so instead of showing zeros. There is no "ROI": the cost of a reminder is not stored.
 */
final class AbandonedCartRecoveryWidget extends StatsOverviewWidget
{
    use ResolvesDashboardPeriod;
    use ShowsStatsFailure;

    private const string NO_CONSENT = 'no_consent';

    #[\Override]
    protected static ?int $sort = 9;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:AbandonedCartRecoveryWidget', 'view_prices');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.abandoned.heading');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $link = AbandonedCartReportPage::canAccess() ? AbandonedCartReportPage::getUrl() : null;

        if (app(AutomationSettings::class)->abandoned_cart_attribution_days === null) {
            return [Stat::make(__('admin_dashboard.abandoned.no_window'), '—')->description(__('admin_dashboard.abandoned.no_window_help'))->color('warning')->url($link)];
        }

        $report = $this->report();
        $money = app(MoneyFormatter::class);
        $locale = app()->getLocale();
        $recovered = array_sum(array_column($report['recovered'], 'count'));
        $revenue = array_map(static fn (array $row): string => $money->formatMinor($row['revenue_minor'], $row['currency'], $locale), $report['recovered']);

        return [
            Stat::make(__('admin_dashboard.abandoned.recovered'), (string) $recovered)->description(__('admin_dashboard.abandoned.started', ['count' => $report['started']]))->color('success')->url($link),
            Stat::make(__('admin_dashboard.abandoned.rate'), $report['started'] === 0 ? '—' : $money->percent(intdiv($recovered * 10000, $report['started']), $locale))->color('primary')->url($link),
            Stat::make(__('admin_dashboard.abandoned.revenue'), $revenue === [] ? '—' : implode(', ', $revenue))->color('success')->url($link),
            Stat::make(__('admin_dashboard.abandoned.sent'), (string) $report['sent'])
                ->description(__('admin_dashboard.abandoned.skipped', ['count' => array_sum($report['skipped']), 'no_consent' => $report['skipped'][self::NO_CONSENT] ?? 0]))
                ->color('gray')
                ->url($link),
        ];
    }

    /**
     * @return array{started: int, by_step: array<string, int>, sent: int, skipped: array<string, int>, opted_out: int, completed_without_link: int, recovered: list<array{currency: string, count: int, revenue_minor: int}>, abandoned_value: list<array{currency: string, carts: int, value_minor: int}>}
     */
    private function report(): array
    {
        [$from, $to] = $this->period();
        $key = $from->toDateString().':'.$to->toDateString();

        return app(ReportMemo::class)->remember('abandoned|'.$key, fn (): array => Cache::remember('dashboard:abandoned:'.$key, config()->integer('dashboard.cache_seconds.abandoned'), fn (): array => app(AbandonedCartReport::class)->between($from, $to)));
    }
}
