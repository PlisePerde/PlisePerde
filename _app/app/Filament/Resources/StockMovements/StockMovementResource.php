<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockMovements;

use App\Enums\InventoryMovementReason;
use App\Filament\Resources\StockMovements\Actions\ReverseMovementAction;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\InventoryMovement;
use App\Services\Inventory\MaterialQuantity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The append-only stock ledger (SIP-04): no create, edit or delete page exists; a mistake is corrected with a linked
 * opposite movement (STK-11).
 */
final class StockMovementResource extends Resource
{
    #[\Override]
    protected static ?string $model = InventoryMovement::class;

    #[\Override]
    protected static ?string $slug = 'stock-movement';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('occurred_at')->label(__('admin.stock.when'))->dateTime()->sortable(),
                TextColumn::make('material')->label(__('admin.materials.code'))->state(static fn (InventoryMovement $record): string => (string) $record->getAttribute('material_code'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'material_id', 'materials', 'code_key', $search)),
                TextColumn::make('reason')->label(__('admin.stock.reason'))->badge()->formatStateUsing(static fn (InventoryMovementReason $state): string => __('admin.stock.reasons.'.$state->value)),
                TextColumn::make('delta_on_hand')->label(__('admin.stock.delta_on_hand'))->formatStateUsing(static fn (int $state, InventoryMovement $record): string => self::signed($state, $record))->color(static fn (int $state): ?string => self::deltaColor($state)),
                TextColumn::make('delta_reserved')->label(__('admin.stock.delta_reserved'))->formatStateUsing(static fn (int $state, InventoryMovement $record): string => self::signed($state, $record))->color(static fn (int $state): ?string => self::deltaColor($state)),
                TextColumn::make('lot_code')->label(__('stock_origin.lot'))->placeholder('—')->toggleable(),
                TextColumn::make('origin')->label(__('stock_origin.origin'))->placeholder('—')
                    ->state(static fn (InventoryMovement $record): ?string => MovementOrigin::label($record))
                    ->url(static fn (InventoryMovement $record): ?string => MovementOrigin::url($record)),
                TextColumn::make('correction')->label(__('stock_origin.correction'))->placeholder('—')->badge()->color('warning')
                    ->state(static fn (InventoryMovement $record): ?string => match (true) {
                        $record->getAttribute('reverses_movement_id') !== null => (string) __('stock_origin.reverses'),
                        (bool) $record->getAttribute('is_reversed') => (string) __('stock_origin.reversed'),
                        default => null,
                    }),
                TextColumn::make('actor_name')->label(__('stock_origin.actor'))->placeholder(__('stock_origin.system'))->toggleable(),
                TextColumn::make('note')->label(__('admin.orders.note'))->limit(60)->formatStateUsing(static fn (string $state): string => MovementOrigin::note($state)),
                TextColumn::make('operation_key')->label(__('stock_columns.operation_key'))->copyable()->searchable()->toggleable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'material_code' => RowLookup::value('materials', 'code_key', 'inventory_movements', 'material_id'),
                'material_unit' => RowLookup::value('materials', 'unit', 'inventory_movements', 'material_id'),
                'lot_code' => RowLookup::value('material_lots', 'lot_code', 'inventory_movements', 'material_lot_id'),
                'actor_name' => RowLookup::value('users', 'name', 'inventory_movements', 'actor_user_id'),
                'is_reversed' => DB::table('inventory_movements as later')->selectRaw('count(*)')->whereColumn('later.reverses_movement_id', 'inventory_movements.id'),
            ]))
            ->recordActions([ReverseMovementAction::make()])
            ->defaultSort('id', 'desc')
            // The ledger only grows: a cursor keeps every page equally cheap (contract §7).
            ->paginationMode(PaginationMode::Cursor)
            ->filters([
                SelectFilter::make('reason')->label(__('admin.stock.reason'))->options(collect(InventoryMovementReason::cases())->mapWithKeys(static fn (InventoryMovementReason $reason): array => [$reason->value => __('admin.stock.reasons.'.$reason->value)])->all()),
                ...MovementFilters::make(),
            ]);
    }

    private static function signed(int $delta, InventoryMovement $record): string
    {
        $unit = $record->getAttribute('material_unit');

        return ($delta > 0 ? '+' : '').(is_string($unit) ? MaterialQuantity::format($delta, $unit) : (string) $delta);
    }

    private static function deltaColor(int $delta): ?string
    {
        return match (true) {
            $delta > 0 => 'success',
            $delta < 0 => 'danger',
            default => null,
        };
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.stock_movement');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.stock.movements');
    }
}
