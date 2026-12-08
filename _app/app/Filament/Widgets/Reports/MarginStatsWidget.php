<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\MarginReport;
use App\Filament\Widgets\Reports\Support\ReportStatsWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\CostCoverage;
use App\Services\Reports\MarginReport as MarginReportData;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Revenue, material cost and margin of sold order lines in the base currency, and how many lines had an unknown or only an
 * estimated cost. The description says what the margin leaves out (SAT-30).
 */
final class MarginStatsWidget extends ReportStatsWidget
{
    protected static function reportPage(): string
    {
        return MarginReport::class;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getDescription(): string
    {
        return __('admin_reports.margin.note', ['currency' => app(BaseCurrency::class)->code()]).' '.__('order_ops.report_refunds.margin_note');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $report = $this->report(MarginReportData::class);

        if (! is_array($report)) {
            return [];
        }

        $currency = app(BaseCurrency::class)->code();
        $percent = $report['margin_basis_points'] === null ? '—' : app(MoneyFormatter::class)->percent($report['margin_basis_points'], app()->getLocale());

        return [
            Stat::make(__('admin_reports.margin.revenue'), $this->money($report['revenue_minor'], $currency)),
            Stat::make(__('admin_reports.margin.cost'), $this->money($report['cost_minor'], $currency)),
            Stat::make(__('admin_reports.margin.labor_cost'), $this->money($report['labor_cost_minor'], $currency)),
            Stat::make(__('admin_reports.margin.shipping_cost'), $this->money($report['shipping_cost_minor'], $currency)),
            Stat::make(__('admin_reports.margin.operating_margin'), $this->money($report['operating_margin_minor'], $currency))
                ->description(($report['operating_margin_basis_points'] === null ? '' : app(MoneyFormatter::class)->percent($report['operating_margin_basis_points'], app()->getLocale()).' · ').__('admin_reports.margin.operating_help')),
            Stat::make(__('order_ops.report_refunds.refunded_net'), $this->money($report['refunded_minor'], $currency)),
            Stat::make(__('order_ops.report_refunds.net_revenue'), $this->money($report['net_revenue_minor'], $currency))->description(__('order_ops.report_refunds.net_revenue_help')),
            Stat::make(__('admin_reports.margin.margin'), $this->money($report['margin_minor'], $currency))->description($percent),
            Stat::make(__('order_ops.report_refunds.net_margin'), $this->money($report['net_margin_minor'], $currency))
                ->description(($report['net_margin_basis_points'] === null ? '' : app(MoneyFormatter::class)->percent($report['net_margin_basis_points'], app()->getLocale()).' · ').__('order_ops.report_refunds.net_margin_help')),
            Stat::make(__('order_ops.reports.cost_share'), ($coverage = CostCoverage::of($report['lines'])) === null ? '—' : app(MoneyFormatter::class)->percent($coverage, app()->getLocale()))->description(__('order_ops.reports.cost_share_help')),
            Stat::make(__('admin_reports.margin.costed'), $report['costed']),
            Stat::make(__('admin_reports.margin.unknown'), $report['unknown']),
            Stat::make(__('admin_reports.margin.estimated_lines'), $report['estimated'])
                ->description(__('admin_reports.margin.estimated_totals', ['revenue' => $this->money($report['estimated_revenue_minor'], $currency), 'cost' => $this->money($report['estimated_cost_minor'], $currency)])),
        ];
    }
}
