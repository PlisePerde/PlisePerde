<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;

/**
 * At which checkout step the abandoned checkouts stopped (whole numbers, four steps).
 */
final class AbandonedStepChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.abandoned.by_step');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.abandoned.started');
    }

    protected function categories(): array
    {
        $report = $this->report(AbandonedCartReportData::class);
        $steps = [];

        foreach (is_array($report) ? $report['by_step'] : [] as $step => $count) {
            $steps[(string) __('admin_reports.abandoned.steps.'.$step)] = $count;
        }

        return $steps;
    }
}
