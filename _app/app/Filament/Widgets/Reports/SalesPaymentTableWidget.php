<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Reports\SalesBreakdown;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Sold orders by payment method (CC-04).
 */
final class SalesPaymentTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('order_ops.reports.payment_methods'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('method')->label(__('order_ops.reports.payment_method')),
                TextColumn::make('count')->label(__('admin_reports.common.count'))->alignEnd(),
                TextColumn::make('total')->label(__('admin_reports.sales.total'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(): array
    {
        $basis = $this->dateBasis();
        $found = $this->remember(SalesBreakdown::class.':payments', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(SalesBreakdown::class)->paymentMethods($from, $to, $basis));
        $rows = [];

        foreach ($found ?? [] as $index => $row) {
            $method = (string) $row->payment_method;
            $label = 'admin.regions.payment_methods.'.$method;
            $rows['payment-'.$index] = ['method' => trans()->has($label) ? (string) __($label) : $method, 'count' => (int) $row->orders_count, 'total' => $this->tableMoney((int) $row->total_minor, (string) $row->currency_code)];
        }

        return $rows;
    }
}
