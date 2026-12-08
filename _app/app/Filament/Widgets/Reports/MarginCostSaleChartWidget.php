<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\MarginReport;
use App\Filament\Widgets\Reports\Support\ReportGroupedChartWidget;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\MarginReport as MarginReportData;

/**
 * Revenue against material cost of the best-selling products of the range, in the base currency (measured lines only).
 */
final class MarginCostSaleChartWidget extends ReportGroupedChartWidget
{
    protected static function reportPage(): string
    {
        return MarginReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.margin.cost_sale_heading');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function currencyCode(): string
    {
        return app(BaseCurrency::class)->code();
    }

    protected function groups(): array
    {
        $report = $this->report(MarginReportData::class);
        $rows = collect(is_array($report) ? app(MarginReportData::class)->byProduct($report['lines']) : [])->filter(static fn (array $row): bool => $row['revenue_minor'] > 0)
            ->sortByDesc('revenue_minor')->take(config()->integer('dashboard.chart_bar_limit'));
        $revenue = [];
        $cost = [];

        foreach ($rows as $row) {
            $revenue[$row['product']] = $row['revenue_minor'];
            $cost[$row['product']] = $row['cost_minor'];
        }

        return $revenue === [] ? [] : [(string) __('admin_reports.margin.revenue') => $revenue, (string) __('admin_reports.margin.cost') => $cost];
    }
}
