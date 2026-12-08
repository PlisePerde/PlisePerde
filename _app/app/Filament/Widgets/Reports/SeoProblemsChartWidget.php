<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SeoReport;
use App\Filament\Widgets\Reports\Support\ReadsSeoFindings;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Seo\SeoAudit;

/**
 * Findings per problem list: one bar for each of the thirteen lists (whole numbers).
 */
final class SeoProblemsChartWidget extends ReportCategoryChartWidget
{
    use ReadsSeoFindings;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    protected static function reportPage(): string
    {
        return SeoReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.seo.chart_heading');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.seo.total');
    }

    protected function categories(): array
    {
        $counts = array_count_values(array_column($this->openFindings(), 'problem'));
        $figures = [];

        foreach (SeoAudit::PROBLEMS as $problem) {
            $figures[(string) __('seo_panel.report.problems.'.$problem)] = $counts[$problem] ?? 0;
        }

        return $figures;
    }
}
