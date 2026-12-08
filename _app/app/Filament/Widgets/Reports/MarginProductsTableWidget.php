<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\MarginReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\MarginReport as MarginReportData;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Revenue, material cost and margin per product, weakest first (CD-02).
 */
final class MarginProductsTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return MarginReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('order_ops.reports.margin_products'), paginated: true)
            ->records(fn (int $page, int $recordsPerPage): LengthAwarePaginator => $this->paginate($this->rows(), $page, $recordsPerPage))
            ->columns([
                TextColumn::make('product')->label(__('admin.orders.product'))->wrap(),
                TextColumn::make('revenue')->label(__('admin_reports.margin.revenue'))->alignEnd(),
                TextColumn::make('cost')->label(__('admin_reports.margin.cost'))->alignEnd(),
                TextColumn::make('margin')->label(__('admin_reports.margin.margin_percent'))->alignEnd(),
                TextColumn::make('outside')->label(__('order_ops.reports.outside'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(): array
    {
        $report = $this->report(MarginReportData::class);
        $currency = app(BaseCurrency::class)->code();
        $rows = [];

        foreach (is_array($report) ? app(MarginReportData::class)->byProduct($report['lines']) : [] as $index => $row) {
            $rows['product-'.$index] = [
                'product' => $row['product'], 'revenue' => $this->tableMoney($row['revenue_minor'], $currency), 'cost' => $this->tableMoney($row['cost_minor'], $currency),
                'margin' => $row['margin_basis_points'] === null ? '—' : app(MoneyFormatter::class)->percent($row['margin_basis_points'], app()->getLocale()), 'outside' => $row['outside'],
            ];
        }

        return $rows;
    }
}
