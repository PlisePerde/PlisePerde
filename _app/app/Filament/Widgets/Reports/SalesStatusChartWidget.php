<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;

/**
 * The orders of the range by status as a doughnut: the five biggest statuses, the rest as "other" (whole numbers).
 */
final class SalesStatusChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.sales.status_chart_heading');
    }

    protected function chartType(): string
    {
        return 'doughnut';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.common.count');
    }

    protected function categories(): array
    {
        $report = $this->salesReport();
        /** @var array<string, int> $statuses */
        $statuses = is_array($report) ? $report['by_status'] : [];
        arsort($statuses);
        $named = [];

        foreach ($statuses as $status => $count) {
            $named[(string) __('admin.orders.statuses.'.$status)] = $count;
        }

        return $named;
    }
}
