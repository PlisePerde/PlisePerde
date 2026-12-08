<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AppointmentReport;
use App\Filament\Widgets\Reports\Support\ReportGroupedChartWidget;
use App\Services\Reports\AppointmentReport as AppointmentReportData;
use Carbon\CarbonImmutable;

/**
 * Requested against completed visits of the range per province, the busiest provinces.
 */
final class AppointmentProvinceChartWidget extends ReportGroupedChartWidget
{
    protected static function reportPage(): string
    {
        return AppointmentReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.appointments.province_heading');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function groups(): array
    {
        $found = $this->remember(AppointmentReportData::class.':province', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(AppointmentReportData::class)->by('province', $from, $to));
        $requested = [];
        $completed = [];

        foreach (array_slice($found ?? [], 0, config()->integer('dashboard.chart_bar_limit')) as $row) {
            $name = $row['name'] ?? (string) __('order_ops.reports.visits.unassigned_province');
            $requested[$name] = $row['requested'];
            $completed[$name] = $row['completed'];
        }

        return $requested === [] ? [] : [(string) __('admin_reports.appointments.requested') => $requested, (string) __('admin_reports.appointments.completed') => $completed];
    }
}
