<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;

/**
 * Why reminders were not sent (no consent, blocked address, daily cap), the most frequent first.
 */
final class AbandonedSkipReasonChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.abandoned.skipped');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function horizontal(): bool
    {
        return true;
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.common.count');
    }

    protected function categories(): array
    {
        $report = $this->report(AbandonedCartReportData::class);
        $reasons = [];

        foreach (is_array($report) ? $report['skipped'] : [] as $reason => $count) {
            $reasons[(string) __('admin_reports.abandoned.reasons.'.$reason)] = $count;
        }

        arsort($reasons);

        return $reasons;
    }
}
