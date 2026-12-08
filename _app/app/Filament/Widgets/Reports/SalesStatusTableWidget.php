<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * How many orders of the range sit in each status, the biggest group first.
 */
final class SalesStatusTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.sales.statuses_heading'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('label')->label(__('admin_reports.sales.status'))->url(static fn (array $record): ?string => OrderResource::canViewAny() ? OrderResource::getUrl('index', ['activeTab' => 'all', 'filters' => ['status' => ['value' => $record['status']]]]) : null),
                TextColumn::make('count')->label(__('admin_reports.common.count'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(): array
    {
        $report = $this->salesReport();
        /** @var array<string, int> $statuses */
        $statuses = is_array($report) ? $report['by_status'] : [];
        arsort($statuses);

        return collect($statuses)->map(static fn (int $count, string $status): array => ['status' => $status, 'label' => (string) __('admin.orders.statuses.'.$status), 'count' => $count])->all();
    }
}
