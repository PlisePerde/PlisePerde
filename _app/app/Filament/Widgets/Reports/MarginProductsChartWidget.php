<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\MarginReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\MarginReport as MarginReportData;

/**
 * The margin percentage of the weakest products of the range (products without a measured cost have no margin and stay out).
 * The percentage is kept in basis points and divided by 100 only for the eye.
 */
final class MarginProductsChartWidget extends ReportCategoryChartWidget
{
    private const int BASIS_POINT_DECIMALS = 2;

    protected static function reportPage(): string
    {
        return MarginReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.margin.products_heading');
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
        return __('admin_reports.margin.margin_percent');
    }

    protected function decimals(): int
    {
        return self::BASIS_POINT_DECIMALS;
    }

    protected function categories(): array
    {
        $report = $this->report(MarginReportData::class);
        $margins = [];

        foreach (is_array($report) ? app(MarginReportData::class)->byProduct($report['lines']) : [] as $row) {
            if ($row['margin_basis_points'] !== null) {
                $margins[$row['product']] = $row['margin_basis_points'];
            }
        }

        return array_slice($margins, 0, config()->integer('dashboard.chart_bar_limit'), true);
    }

    /**
     * Percentages are not added up: the caption names the weakest product instead.
     *
     * @param  non-empty-array<string, int>  $figures
     */
    protected function summary(array $figures): string
    {
        $weakest = array_key_first($figures);

        return (string) __('admin_reports.margin.products_summary', ['product' => $weakest, 'margin' => $this->formatted($figures[$weakest])]);
    }
}
