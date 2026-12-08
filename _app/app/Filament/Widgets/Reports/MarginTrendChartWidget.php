<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\MarginReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\MarginReport as MarginReportData;

/**
 * The gross margin (revenue minus material cost, measured lines only) per shop day of the range, in the base currency.
 */
final class MarginTrendChartWidget extends ReportCategoryChartWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 'full';

    protected static function reportPage(): string
    {
        return MarginReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.margin.trend_heading');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.margin.margin');
    }

    protected function currencyCode(): string
    {
        return app(BaseCurrency::class)->code();
    }

    protected function categories(): array
    {
        $report = $this->report(MarginReportData::class);
        $format = config()->string('regional.date_format');
        $days = [];

        foreach (is_array($report) ? app(MarginReportData::class)->byDay($report['lines']) : [] as $day => $figures) {
            $days[date($format, (int) strtotime($day))] = $figures['revenue_minor'] - $figures['cost_minor'];
        }

        return $days;
    }
}
