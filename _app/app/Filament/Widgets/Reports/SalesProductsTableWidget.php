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
 * The products sold most in the range (CC-04).
 */
final class SalesProductsTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('order_ops.reports.top_products'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('product')->label(__('admin.orders.product'))->wrap(),
                TextColumn::make('quantity')->label(__('order_ops.reports.quantity'))->alignEnd(),
                TextColumn::make('net')->label(__('order_ops.reports.net_without_tax'))->alignEnd(),
                TextColumn::make('total')->label(__('admin.orders.line_total'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(): array
    {
        $basis = $this->dateBasis();
        $found = $this->remember(SalesBreakdown::class.':products', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(SalesBreakdown::class)->products($from, $to, $basis));
        $rows = [];

        foreach ($found ?? [] as $index => $row) {
            $rows['product-'.$index] = ['product' => (string) $row->product, 'quantity' => (int) $row->quantity, 'net' => $this->tableMoney((int) $row->net_minor, (string) $row->currency_code), 'total' => $this->tableMoney((int) $row->total_minor, (string) $row->currency_code)];
        }

        return $rows;
    }
}
