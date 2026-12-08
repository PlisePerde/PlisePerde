<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\MaterialShortageStatus;
use App\Enums\OrderAddressKind;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderNote;
use App\Services\Localization\ShopClock;
use App\Services\Orders\PendingCancellations;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * What staff need to set priorities without opening each order (docs/06-panels/blueprints/admin-order.md, M-05). Every
 * value comes from a sub-select of the list query, so a longer page adds no query.
 */
final class OrderListColumns
{
    /**
     * @param  Builder<Order>  $query
     */
    public static function select(Builder $query): void
    {
        $of = static fn (string $table): QueryBuilder => DB::table($table)->whereColumn($table.'.order_id', 'orders.id');

        $query->addSelect([
            'line_count' => $of('order_items')->selectRaw('count(*)'),
            'piece_count' => $of('order_items')->selectRaw('coalesce(sum(quantity), 0)'),
            'ship_province' => $of('order_addresses')->selectRaw('max(province_name)')->where('kind', OrderAddressKind::Shipping->value),
            'captured_count' => DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')->selectRaw('count(*)')->whereColumn('a.order_id', 'orders.id')->where('o.kind', 'capture')->where('o.status', 'succeeded'),
            'note_count' => $of('order_notes')->selectRaw('count(*)')->where('visibility', OrderNote::INTERNAL),
            'cancel_waiting' => PendingCancellations::orderIds()->whereColumn('requests.order_id', 'orders.id')->limit(1),
            'shortage_count' => $of('material_shortages')->selectRaw('count(*)')->where('status', MaterialShortageStatus::Open->value),
        ]);
    }

    /**
     * @return list<TextColumn>
     */
    public static function columns(): array
    {
        $attribute = static fn (Order $record, string $name): mixed => $record->getAttributeValue($name);

        return [
            TextColumn::make('promised_delivery_date')->label(__('order_infolist.promised'))->date()->placeholder('—')->toggleable()
                ->color(static fn (Order $record): ?string => self::isOverdue($record) ? 'danger' : null),
            TextColumn::make('payment_method')->label(__('order_ops.list.payment_method'))->placeholder('—')->toggleable()
                ->formatStateUsing(static fn (mixed $state): string => (string) __('order_payments.methods.'.($state instanceof \BackedEnum ? $state->value : $state))),
            TextColumn::make('payment_state')->label(__('order_ops.list.payment_state'))->badge()->toggleable()
                ->state(static fn (Order $record): string => (string) __('order_ops.list.'.((int) $attribute($record, 'captured_count') > 0 ? 'collected' : 'not_collected')))
                ->color(static fn (Order $record): string => (int) $attribute($record, 'captured_count') > 0 ? 'success' : 'gray'),
            TextColumn::make('lines')->label(__('order_ops.list.lines'))->toggleable(isToggledHiddenByDefault: true)
                ->state(static fn (Order $record): string => (string) __('order_ops.list.line_summary', ['lines' => (int) $attribute($record, 'line_count'), 'pieces' => (int) $attribute($record, 'piece_count')])),
            TextColumn::make('source')->label(__('order_ops.list.channel'))->toggleable(isToggledHiddenByDefault: true)
                ->formatStateUsing(static fn (mixed $state): string => (string) __('order_ops.list.channels.'.($state instanceof \BackedEnum ? $state->value : $state))),
            TextColumn::make('ship_province')->label(__('order_ops.list.province'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true)
                ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
            TextColumn::make('alerts')->label(__('order_ops.list.alerts'))->badge()->color('warning')->placeholder('—')->toggleable()
                ->state(static fn (Order $record): array => array_values(array_filter([
                    $attribute($record, 'cancel_waiting') === null ? null : (string) __('order_ops.list.alert_cancel'),
                    (int) $attribute($record, 'shortage_count') > 0 ? (string) __('order_ops.list.alert_shortage') : null,
                    (int) $attribute($record, 'note_count') > 0 ? (string) __('order_ops.list.alert_note') : null,
                ]))),
        ];
    }

    private static function isOverdue(Order $record): bool
    {
        $day = $record->getAttribute('promised_delivery_date');

        return $day !== null && substr((string) $day, 0, 10) < app(ShopClock::class)->today()
            && in_array($record->status, [OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed], true);
    }
}
