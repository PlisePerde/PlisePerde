<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockMovements\Pages;

use App\Filament\Resources\StockMovements\MovementFilters;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Filament\Support\ExportPasswordField;
use App\Filament\Widgets\Lists\StockMovementsChartWidget;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\MaterialBalance;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\MaterialUnits;
use App\Services\Inventory\MovementExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ListStockMovements extends ListRecords
{
    #[\Override]
    protected static string $resource = StockMovementResource::class;

    /**
     * With one material chosen: what it opened with, what came and went, and what it closed with.
     */
    #[\Override]
    public function getSubheading(): ?string
    {
        $materialId = $this->tableFilters['material']['value'] ?? null;
        $unit = is_numeric($materialId) ? app(MaterialUnits::class)->of((int) $materialId) : null;

        if ($unit === null) {
            return null;
        }

        [$from, $before] = MovementFilters::bounds((array) ($this->tableFilters['period'] ?? []));
        $balance = app(MaterialBalance::class)->between((int) $materialId, $from, $before);

        return (string) __('order_ops.stock.balance', array_map(static fn (int $quantity): string => MaterialQuantity::format($quantity, $unit), $balance));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('order_ops.stock.export'))
                ->color('gray')
                ->visible(static fn (): bool => StockMovementResource::canViewAny() && (bool) Auth::user()?->can('export_data'))
                ->schema([ExportPasswordField::make()])
                ->action(function (): StreamedResponse {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && StockMovementResource::canViewAny() && $actor->can('export_data'), 403);

                    $ids = array_values($this->getFilteredTableQuery()?->reorder()->orderByDesc('inventory_movements.id')->limit(config()->integer('panel_limits.stock_movements.export_rows'))->toBase()->pluck('inventory_movements.id')->map(intval(...))->all() ?? []);
                    $withCost = $actor->can('view_costs');
                    app(AuditLogger::class)->record('inventory', 'stock_movements_exported', 'Stock movements exported', ['rows' => count($ids), 'with_cost' => $withCost, 'filters' => $this->tableFilters]);
                    $csv = app(MovementExport::class)->csv($ids, $withCost);

                    return response()->streamDownload(static function () use ($csv): void {
                        echo $csv;
                    }, 'stock-movements.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [StockMovementsChartWidget::class];
    }
}
