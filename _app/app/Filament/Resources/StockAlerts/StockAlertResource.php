<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockAlerts;

use App\Filament\Pages\PurchaseSuggestionsPage;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\StockAlerts\Pages\ListStockAlerts;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\QueueBulkAction;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\Material;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\StockAlertAcknowledgement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Low-stock alerts: the system opens and resolves them; people only mark them as seen.
 */
final class StockAlertResource extends Resource
{
    #[\Override]
    protected static ?string $model = StockAlert::class;

    #[\Override]
    protected static ?string $slug = 'low-stock-alert';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('material')->label(__('admin.materials.code'))->state(static fn (StockAlert $record): string => (string) $record->getAttribute('material_code'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'material_id', 'materials', 'code_key', $search)),
                TextColumn::make('material_name')->label(__('admin.materials.name'))->url(static fn (StockAlert $record): ?string => self::materialUrl($record))->wrap(),
                TextColumn::make('available_now')->label(__('stock_columns.available_now'))->state(static fn (StockAlert $record): string => self::quantity($record, 'available_now_qty')),
                TextColumn::make('threshold')->label(__('stock_columns.threshold'))->state(static fn (StockAlert $record): string => self::quantity($record, $record->level === 'critical' ? 'critical_threshold_qty' : 'low_threshold_qty')),
                TextColumn::make('available_qty_at_open')->label(__('stock_columns.available_at_open'))->formatStateUsing(static fn (StockAlert $record): string => self::quantity($record, 'available_qty_at_open'))->toggleable(),
                ...StockAlertSupplyColumns::make(),
                TextColumn::make('level')->label(__('admin.stock.level'))->badge()->color(static fn (string $state): string => $state === 'critical' ? 'danger' : 'warning')->formatStateUsing(static fn (string $state): string => __('admin.stock.levels.'.$state)),
                TextColumn::make('status')->label(__('admin_common.status'))->formatStateUsing(static fn (string $state): string => __('admin.stock.alert_statuses.'.$state)),
                TextColumn::make('opened_at')->label(__('admin.stock.when'))->dateTime()->sortable(),
                // Who marked the alert as seen and when (AW-04): the colleague to ask about it.
                TextColumn::make('seen_by')->label(__('admin.stock.seen_by'))->state(static fn (StockAlert $record): ?string => $record->getAttribute('seen_by_name'))->placeholder('—')->toggleable(),
                TextColumn::make('seen_at')->label(__('admin.stock.seen_at'))->dateTime()->placeholder('—')->toggleable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'material_code' => RowLookup::value('materials', 'code_key', 'stock_alerts', 'material_id'),
                'material_name' => RowLookup::value('materials', 'name', 'stock_alerts', 'material_id'),
                'seen_by_name' => RowLookup::value('users', 'name', 'stock_alerts', 'seen_by_user_id'),
                'material_unit' => RowLookup::value('materials', 'unit', 'stock_alerts', 'material_id'),
                'low_threshold_qty' => RowLookup::value('materials', 'low_stock_threshold_qty', 'stock_alerts', 'material_id'),
                'critical_threshold_qty' => RowLookup::value('materials', 'critical_stock_threshold_qty', 'stock_alerts', 'material_id'),
                'available_now_qty' => DB::table('inventory_levels')->selectRaw('on_hand_qty - reserved_qty')->whereColumn('inventory_levels.material_id', 'stock_alerts.material_id'),
            ]))
            // Critical alerts first ("critical" sorts before "low"), then the one waiting longest.
            ->defaultSort(static fn (Builder $query): Builder => $query->orderBy('level')->orderBy('opened_at')->orderBy('id'))
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(['open' => __('admin.stock.alert_statuses.open'), 'seen' => __('admin.stock.alert_statuses.seen'), 'resolved' => __('admin.stock.alert_statuses.resolved')]),
                SelectFilter::make('level')->label(__('admin.stock.level'))->options(['low' => __('admin.stock.levels.low'), 'critical' => __('admin.stock.levels.critical')]),
            ])
            ->toolbarActions([BulkActionGroup::make([self::markSeenSelected()])])
            ->recordActions([
                Action::make('purchaseSuggestion')
                    ->label(__('notification_followups.purchase_suggestion'))
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->color('gray')
                    ->visible(static fn (StockAlert $record): bool => $record->status !== 'resolved' && PurchaseSuggestionsPage::canAccess())
                    ->url(static fn (StockAlert $record): string => PurchaseSuggestionsPage::getUrl(['material' => $record->getAttribute('material_code')])),
                Action::make('markSeen')
                    ->label(__('admin.stock.mark_seen'))
                    ->visible(static function (StockAlert $record): bool {
                        $user = Auth::user();

                        return $user instanceof User && app(StockAlertAcknowledgement::class)->isOpen($record) && $user->can('update', $record);
                    })
                    ->action(static fn (StockAlert $record) => self::markSeen($record)),
            ]);
    }

    private static function quantity(StockAlert $record, string $attribute): string
    {
        $quantity = $record->getAttribute($attribute);
        $unit = $record->getAttribute('material_unit');

        return $quantity === null || ! is_string($unit) ? '—' : MaterialQuantity::format((int) $quantity, $unit);
    }

    private static function materialUrl(StockAlert $record): ?string
    {
        $material = Material::query()->find($record->getAttribute('material_id'));

        return $material instanceof Material && MaterialResource::canEdit($material) ? MaterialResource::getUrl('edit', ['record' => $material]) : null;
    }

    private static function markSeen(StockAlert $record): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('update', $record), 403);

        app(StockAlertAcknowledgement::class)->markSeen($record, $actor);
    }

    private static function markSeenSelected(): BulkAction
    {
        return QueueBulkAction::make(
            'markSeenSelected',
            static fn (Model $record): bool => $record instanceof StockAlert && app(StockAlertAcknowledgement::class)->isOpen($record) && (bool) Auth::user()?->can('update', $record),
            static function (Model $record): void {
                assert($record instanceof StockAlert);
                self::markSeen($record);
            },
            static fn (): bool => (bool) Auth::user()?->can('Update:StockAlert'),
            \RuntimeException::class,
        )->label(__('admin_queue_tables.mark_seen_selected'));
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(StockAlert::query()->where('status', 'open'));
    }

    public static function getPages(): array
    {
        return ['index' => ListStockAlerts::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.stock_alert');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.stock.alerts');
    }
}
