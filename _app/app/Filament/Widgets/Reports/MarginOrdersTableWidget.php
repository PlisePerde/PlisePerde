<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\MarginReport;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Orders\OrderPanelAddress;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\MarginReport as MarginReportData;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The sold order lines of the range with their revenue, material cost and margin (SAT-29); an unknown cost shows a dash and an
 * estimated one is marked (SAT-31). Paged, because
 * a busy month has far more orders than one screen.
 */
final class MarginOrdersTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return MarginReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.margin.orders_heading'), paginated: true)
            ->records(function (int $page, int $recordsPerPage, array $filters, ?string $sortColumn, ?string $sortDirection): LengthAwarePaginator {
                $rows = collect($this->rows());
                $kind = $filters['coverage']['value'] ?? null;
                $rows = $kind === 'unknown' ? $rows->filter(static fn (array $row): bool => $row['margin_bp'] === null) : ($kind === 'low' ? $rows->filter(static fn (array $row): bool => $row['low']) : $rows);

                if ($sortColumn === 'margin') {
                    $rows = $sortDirection === 'desc' ? $rows->sortByDesc(static fn (array $row): int => $row['margin_bp'] ?? PHP_INT_MIN) : $rows->sortBy(static fn (array $row): int => $row['margin_bp'] ?? PHP_INT_MAX);
                }

                return $this->paginate($rows->all(), $page, $recordsPerPage);
            })
            ->filters([
                SelectFilter::make('coverage')->label(__('order_ops.reports.coverage'))->options(['low' => __('order_ops.reports.low_margin'), 'unknown' => __('order_ops.reports.unknown_cost')]),
            ])
            ->columns([
                TextColumn::make('number')->label(__('admin_reports.margin.order_number'))->url(static fn (array $record): ?string => self::orderUrl($record['number'])),
                TextColumn::make('product')->label(__('admin.orders.product'))->wrap(),
                TextColumn::make('revenue')->label(__('admin_reports.margin.revenue'))->alignEnd(),
                TextColumn::make('refunded')->label(__('order_ops.report_refunds.refunded_net'))->alignEnd(),
                TextColumn::make('cost')->label(__('admin_reports.margin.cost'))->alignEnd(),
                TextColumn::make('margin')->label(__('admin_reports.margin.margin_percent'))->alignEnd()->sortable()
                    ->color(static fn (array $record): ?string => $record['low'] ? 'danger' : null)
                    ->description(static fn (array $record): ?string => $record['low'] ? (string) __('order_ops.reports.low_margin') : null),
                TextColumn::make('estimate')->label(__('admin_reports.margin.estimate_column'))->badge()->color('warning'),
            ]);
    }

    private static function orderUrl(string $orderNumber): ?string
    {
        // The order page checks the record itself; reading every order here would cost a query per row.
        return OrderResource::canViewAny() && $orderNumber !== '' ? OrderResource::getUrl('view', ['record' => app(OrderPanelAddress::class)->slugFor($orderNumber)]) : null;
    }

    /**
     * @return array<array-key, array<string, mixed>> keyed by order number and line
     */
    private function rows(): array
    {
        $report = $this->report(MarginReportData::class);
        $currency = app(BaseCurrency::class)->code();
        $rows = [];

        foreach (is_array($report) ? $report['lines'] : [] as $line) {
            $rows[$line['number'].'#'.$line['line_no']] = [
                'number' => $line['number'], 'order_public_id' => $line['order_public_id'], 'product' => $line['product'],
                'margin_bp' => $line['margin_basis_points'], 'low' => $line['margin_basis_points'] !== null && $line['margin_basis_points'] < config()->integer('panel_limits.reports.low_margin_bp'), 'revenue' => $this->tableMoney($line['revenue_minor'], $currency),
                'refunded' => $line['refunded_minor'] === 0 ? '—' : $this->tableMoney($line['refunded_minor'], $currency),
                'cost' => $line['cost_minor'] === null ? '—' : $this->tableMoney($line['cost_minor'], $currency),
                'margin' => $line['margin_basis_points'] === null ? '—' : app(MoneyFormatter::class)->percent($line['margin_basis_points'], app()->getLocale()),
                'estimate' => $line['estimated'] ? (string) __('admin_reports.margin.estimated') : null,
            ];
        }

        return $rows;
    }
}
