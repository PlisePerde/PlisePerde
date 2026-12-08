<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Recovered baskets and their revenue, per currency (currencies are never added together).
 */
final class AbandonedRecoveredTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.abandoned.recovered'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('currency')->label(__('admin_reports.common.currency')),
                TextColumn::make('count')->label(__('admin_reports.common.count'))->alignEnd(),
                TextColumn::make('revenue')->label(__('admin_reports.abandoned.revenue'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>> keyed by the currency
     */
    private function rows(): array
    {
        $report = $this->report(AbandonedCartReportData::class);

        /** @var list<array{currency: string, count: int, revenue_minor: int}> $recovered */
        $recovered = is_array($report) ? $report['recovered'] : [];

        return collect($recovered)->mapWithKeys(fn (array $row): array => [$row['currency'] => ['currency' => $row['currency'], 'count' => $row['count'], 'revenue' => $this->tableMoney($row['revenue_minor'], $row['currency'])]])->all();
    }
}
