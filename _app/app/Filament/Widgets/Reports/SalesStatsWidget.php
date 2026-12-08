<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Reports\Support\ReportStatsWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\PeriodChange;
use App\Services\Reports\SalesReport as SalesReportData;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Orders, revenue, average basket, VAT, discounts and shipping of the range, one set of figures per currency.
 */
final class SalesStatsWidget extends ReportStatsWidget
{
    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $stats = [];
        $before = $this->previousCurrencies();
        $compare = function (int $now, int $then, string $shown): string {
            $change = PeriodChange::basisPoints($now, $then);

            return (string) __($change === null ? 'order_ops.reports.previous_only' : 'order_ops.reports.previous', ['value' => $shown, 'change' => $change === null ? '' : ($change > 0 ? '+' : '').app(MoneyFormatter::class)->percent($change, app()->getLocale())]);
        };

        foreach ($this->currencies() as $currency => $entry) {
            $then = $before[$currency] ?? ['count' => 0, 'total_minor' => 0];
            $stats[] = Stat::make($currency.' · '.__('admin_reports.sales.orders'), $entry['count'])->description(__('order_ops.reports.definitions.orders_'.$this->dateBasis()->value).' '.$compare($entry['count'], $then['count'], (string) $then['count']));
            $stats[] = Stat::make($currency.' · '.__('admin_reports.sales.total'), $this->money($entry['total_minor'], $currency))->description(__('order_ops.reports.definitions.total').' '.$compare($entry['total_minor'], $then['total_minor'], $this->money($then['total_minor'], $currency)));
            $stats[] = Stat::make($currency.' · '.__('queue_hints.refunded'), $this->money($entry['refund_minor'], $currency))->description(__('queue_hints.refunded_help'));
            $stats[] = Stat::make($currency.' · '.__('queue_hints.net_sales'), $this->money($entry['net_minor'], $currency))->description(__('order_ops.reports.definitions.net'));
            $stats[] = Stat::make($currency.' · '.__('admin_reports.sales.average'), $this->money($entry['average_minor'], $currency))->description(__('order_ops.reports.definitions.average'));
            $stats[] = Stat::make($currency.' · '.__('admin_reports.sales.tax'), $this->money($entry['tax_minor'], $currency))->description(__('order_ops.reports.definitions.tax'));
            $stats[] = Stat::make($currency.' · '.__('admin_reports.sales.discount'), $this->money($entry['discount_minor'], $currency))->description(__('order_ops.reports.definitions.discount'));
            $stats[] = Stat::make($currency.' · '.__('admin_reports.sales.shipping'), $this->money($entry['shipping_minor'], $currency))->description(__('order_ops.reports.definitions.shipping'));
        }

        return $stats === [] ? [Stat::make(__('admin_reports.sales.orders'), 0)->description(__('admin_reports.common.empty'))] : $stats;
    }

    /**
     * @return array<string, array{count: int, total_minor: int}>
     */
    private function previousCurrencies(): array
    {
        $basis = $this->dateBasis();
        $report = $this->remember(SalesReportData::class.':previous', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(SalesReportData::class)->between(...[...PeriodChange::previous($from, $to), false, $basis]));

        return is_array($report) ? $report['currencies'] : [];
    }

    /**
     * @return array<string, array{count: int, total_minor: int, tax_minor: int, discount_minor: int, shipping_minor: int, average_minor: int, refund_minor: int, net_minor: int}>
     */
    private function currencies(): array
    {
        $report = $this->salesReport();

        return is_array($report) ? $report['currencies'] : [];
    }
}
