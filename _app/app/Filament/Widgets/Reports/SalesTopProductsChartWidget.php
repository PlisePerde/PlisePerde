<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\SalesBreakdown;
use Carbon\CarbonImmutable;

/**
 * The products sold most in the range, a horizontal bar per product (units, so currencies need no conversion).
 */
final class SalesTopProductsChartWidget extends ReportCategoryChartWidget
{
    private const int PRODUCTS = 10;

    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.sales.products_chart_heading');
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
        return __('order_ops.reports.quantity');
    }

    protected function categories(): array
    {
        $basis = $this->dateBasis();
        $found = $this->remember(SalesBreakdown::class.':products', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(SalesBreakdown::class)->products($from, $to, $basis));
        $units = [];

        foreach ($found ?? [] as $row) {
            $units[(string) $row->product] = ($units[(string) $row->product] ?? 0) + (int) $row->quantity;
        }

        arsort($units);

        return array_slice($units, 0, self::PRODUCTS, true);
    }
}
