<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AppointmentReport;
use App\Filament\Widgets\Reports\Support\ReportGroupedChartWidget;
use App\Services\Reports\AppointmentReport as AppointmentReportData;

/**
 * Requested against completed visits per appointment kind (whole numbers).
 */
final class AppointmentChartWidget extends ReportGroupedChartWidget
{
    protected static function reportPage(): string
    {
        return AppointmentReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.appointments.chart_heading');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function groups(): array
    {
        $report = $this->report(AppointmentReportData::class);
        $requested = [];
        $completed = [];

        foreach (is_array($report) ? $report : [] as $row) {
            $kind = (string) __('admin_reports.appointments.kinds.'.$row['kind']);
            $requested[$kind] = $row['requested'];
            $completed[$kind] = $row['completed'];
        }

        return $requested === [] ? [] : [(string) __('admin_reports.appointments.requested') => $requested, (string) __('admin_reports.appointments.completed') => $completed];
    }
}
