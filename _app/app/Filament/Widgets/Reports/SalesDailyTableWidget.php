<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Orders and revenue of every day of the range, per currency; the key of a row is `{currency}|{day}`.
 */
final class SalesDailyTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.sales.daily_heading'), paginated: true)
            ->records(fn (int $page, int $recordsPerPage): LengthAwarePaginator => $this->paginate($this->rows(), $page, $recordsPerPage))
            ->columns([
                TextColumn::make('currency')->label(__('admin_reports.common.currency')),
                TextColumn::make('day')->label(__('admin_reports.sales.day'))->date(),
                TextColumn::make('count')->label(__('admin_reports.common.count'))->alignEnd(),
                TextColumn::make('total')->label(__('admin_reports.sales.daily_total'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(): array
    {
        $report = $this->salesReport();
        $rows = [];

        foreach (is_array($report) ? $report['currencies'] : [] as $currency => $entry) {
            foreach ($entry['daily'] as $day => $figures) {
                $rows[$currency.'|'.$day] = ['currency' => (string) $currency, 'day' => $day, 'count' => $figures['count'], 'total' => $this->tableMoney($figures['total_minor'], (string) $currency)];
            }
        }

        return $rows;
    }
}
