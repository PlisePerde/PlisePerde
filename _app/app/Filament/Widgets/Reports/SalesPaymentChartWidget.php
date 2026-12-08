<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\SalesBreakdown;
use Carbon\CarbonImmutable;

/**
 * Sold orders of the range by payment method as a doughnut (order counts, so currencies need no conversion).
 */
final class SalesPaymentChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.sales.payment_chart_heading');
    }

    protected function chartType(): string
    {
        return 'doughnut';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.sales.orders');
    }

    protected function categories(): array
    {
        $basis = $this->dateBasis();
        $found = $this->remember(SalesBreakdown::class.':payments', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(SalesBreakdown::class)->paymentMethods($from, $to, $basis));
        $counts = [];

        foreach ($found ?? [] as $row) {
            $key = 'admin.regions.payment_methods.'.$row->payment_method;
            $label = trans()->has($key) ? (string) __($key) : (string) $row->payment_method;
            $counts[$label] = ($counts[$label] ?? 0) + (int) $row->orders_count;
        }

        arsort($counts);

        return $counts;
    }
}
