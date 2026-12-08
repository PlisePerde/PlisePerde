<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\Schemas\OrderInfolist;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Orders\OrderPanelAddress;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Orders: list and view only; changes go through OrderStatusTransitionService (docs/06-panels/blueprints/admin-order.md).
 */
final class OrderResource extends Resource
{
    #[\Override]
    protected static ?string $model = Order::class;

    #[\Override]
    protected static ?string $slug = 'order';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'order_number';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    /**
     * The panel search finds an order by its number only, typed the way the list accepts it; results carry no contact data.
     *
     * @return list<string>
     */
    #[\Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['order_number'];
    }

    /**
     * @param  Builder<Model>  $query
     */
    #[\Override]
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $query->whereLike('order_number', '%'.app(OrderNumberFormat::class)->searchTerm(trim($search)).'%');
    }

    /**
     * The order address is the lower-case order number (`/admin/order/pp-2026-1/`); an internal id never appears (CK-008).
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function getUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        $record = $parameters['record'] ?? null;

        if ($record instanceof Order) {
            $parameters['record'] = app(OrderPanelAddress::class)->slugOf($record);
        }

        return parent::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
    }

    /**
     * The number opens the order; the old `public_id` address still resolves (ViewOrder then redirects to the number).
     */
    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $value = app(OrderPanelAddress::class)->numberOf((string) $key);
        $query = self::getRecordRouteBindingEloquentQuery();
        $query = $modifyQuery instanceof Closure ? ($modifyQuery($query) ?? $query) : $query;

        $record = $query->clone()->where('order_number', $value)->first();

        return $record ?? $query->where('public_id', $value)->first();
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.order');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.orders.title');
    }
}
