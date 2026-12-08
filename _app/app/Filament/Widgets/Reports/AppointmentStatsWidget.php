<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AppointmentReport;
use App\Filament\Widgets\Reports\Support\ReportStatsWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\AppointmentReport as AppointmentReportData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Requested and completed visits of the range, and the share of completed sales visits that became an order.
 */
final class AppointmentStatsWidget extends ReportStatsWidget
{
    protected static function reportPage(): string
    {
        return AppointmentReport::class;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    private function share(int $part, int $whole): string
    {
        return $whole === 0 ? '—' : app(MoneyFormatter::class)->percent(intdiv($part * 20000 + $whole, 2 * $whole), app()->getLocale());
    }

    private function confirmationTime(): string
    {
        $median = $this->remember(AppointmentReportData::class.':confirm', static fn (CarbonImmutable $from, CarbonImmutable $to): array => ['minutes' => app(AppointmentReportData::class)->medianConfirmationMinutes($from, $to)]);

        return ($median['minutes'] ?? null) === null ? '—' : CarbonInterval::minutes($median['minutes'])->cascade()->locale(app()->getLocale())->forHumans(['parts' => 2]);
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $rows = $this->report(AppointmentReportData::class);
        $rows = is_array($rows) ? $rows : [];
        $requested = array_sum(array_column($rows, 'requested'));
        $completed = array_sum(array_column($rows, 'completed'));
        $sales = array_filter($rows, static fn (array $row): bool => in_array($row['kind'], config()->array('appointments.sales_kinds'), true));
        $salesCompleted = array_sum(array_column($sales, 'completed'));
        $ordered = array_sum(array_column($sales, 'completed_orders'));

        return [
            Stat::make(__('admin_reports.appointments.requested'), $requested),
            Stat::make(__('admin_reports.appointments.completed'), $completed),
            Stat::make(__('admin_reports.appointments.overall_conversion'), $salesCompleted > 0 ? app(MoneyFormatter::class)->percent((int) round($ordered * 100 / $salesCompleted) * 100, app()->getLocale()) : '—')
                ->description(__('order_ops.conversion.appointments')),
            Stat::make(__('order_ops.reports.visits.open'), array_sum(array_column($rows, 'open'))),
            Stat::make(__('order_ops.reports.visits.no_show_rate'), $this->share((int) array_sum(array_column($rows, 'no_show')), (int) (array_sum(array_column($rows, 'no_show')) + $completed)))
                ->description(__('order_ops.reports.visits.no_show_definition')),
            Stat::make(__('order_ops.reports.visits.cancel_rate'), $this->share((int) array_sum(array_column($rows, 'cancelled')), (int) $requested))
                ->description(__('order_ops.reports.visits.cancel_definition')),
            Stat::make(__('order_ops.reports.visits.confirm_time'), $this->confirmationTime())->description(__('order_ops.reports.visits.confirm_definition')),
        ];
    }
}
