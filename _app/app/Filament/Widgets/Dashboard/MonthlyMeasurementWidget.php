<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\LatestMonthlyReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * W15: the figures of the newest monthly measurement report (T-5.1.01, ADR-0061; admin-dashboard-widgets.md §6.16): performance targets,
 * conversion against the months before, searches without results, payments of unknown result and the backup verdict. It only reads
 * the stored file `reports:monthly` wrote; nothing is measured here.
 */
final class MonthlyMeasurementWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    #[\Override]
    protected static ?int $sort = 16;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:MonthlyMeasurementWidget');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.monthly.heading');
    }

    protected function getDescription(): ?string
    {
        $report = app(LatestMonthlyReport::class)->report();

        return $report === null ? null : trans()->string('admin_dashboard.monthly.description', ['month' => (string) $report['month']]);
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $report = app(LatestMonthlyReport::class)->report();

        if ($report === null) {
            return [Stat::make(__('admin_dashboard.monthly.heading'), '—')->description(__('admin_dashboard.monthly.none'))->color('gray')];
        }

        return [$this->vitals($report), $this->conversion($report), $this->searches($report), $this->payments($report), $this->backups($report)];
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function vitals(array $report): Stat
    {
        $metrics = array_values(array_filter((array) ($report['web_vitals'] ?? []), is_array(...)));
        $measured = array_values(array_filter($metrics, static fn (array $metric): bool => is_bool($metric['within_target'] ?? null)));
        $within = count(array_filter($measured, static fn (array $metric): bool => $metric['within_target'] === true));

        if ($measured === []) {
            return Stat::make(__('admin_dashboard.monthly.vitals'), '—')->description(__('admin_dashboard.monthly.vitals_none'))->color('gray');
        }

        return Stat::make(__('admin_dashboard.monthly.vitals'), __('admin_dashboard.monthly.vitals_value', ['within' => $within, 'measured' => count($measured)]))
            ->color($within === count($measured) ? 'success' : 'danger');
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function conversion(array $report): Stat
    {
        $conversion = (array) ($report['conversion'] ?? []);
        $carts = (int) ($conversion['carts'] ?? 0);
        $orders = (int) ($conversion['orders'] ?? 0);
        $verdict = $conversion['not_below_previous'] ?? null;
        // Basis points from the two counts with whole numbers, rounded half up; the stored decimal rate is not used.
        $basisPoints = $carts === 0 ? 0 : intdiv($orders * 20000 + $carts, 2 * $carts);

        return Stat::make(__('admin_dashboard.monthly.conversion'), app(MoneyFormatter::class)->percent($basisPoints, app()->getLocale()))
            ->description(is_bool($verdict) ? trans()->string('admin_dashboard.monthly.conversion_'.($verdict ? 'kept' : 'fell')) : null)
            ->color(is_bool($verdict) ? ($verdict ? 'success' : 'danger') : 'gray');
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function searches(array $report): Stat
    {
        $searches = (array) ($report['searches'] ?? []);

        return Stat::make(__('admin_dashboard.monthly.searches'), __('admin_dashboard.monthly.searches_value', ['empty' => (int) ($searches['without_results'] ?? 0), 'total' => (int) ($searches['total'] ?? 0)]))->color('gray');
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function payments(array $report): Stat
    {
        $unknown = (int) (((array) ($report['payments'] ?? []))['unknown_now'] ?? 0);

        return Stat::make(__('admin_dashboard.monthly.payments'), $unknown)->color($unknown > 0 ? 'danger' : 'success');
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function backups(array $report): Stat
    {
        $backups = (array) ($report['backups'] ?? []);
        $issues = count((array) ($backups['issues'] ?? []));
        $healthy = ($backups['healthy'] ?? false) === true;

        return Stat::make(__('admin_dashboard.monthly.backups'), $healthy ? __('admin_dashboard.monthly.backups_healthy') : __('admin_dashboard.monthly.backups_problems', ['count' => $issues]))
            ->color($healthy ? 'success' : 'danger');
    }
}
