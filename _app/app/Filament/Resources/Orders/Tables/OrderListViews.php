<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Services\Invoicing\UninvoicedOrders;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Orders\PendingCancellations;
use App\Services\Payments\CapturedPayments;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * The daily work views of the order list and the filters that narrow them (docs/06-panels/blueprints/admin-order.md, M-04).
 * A tab and its badge read the same condition, so the number always matches the rows.
 */
final class OrderListViews
{
    /**
     * @return array<string, Tab>
     */
    public static function tabs(): array
    {
        $tabs = ['all' => Tab::make(__('order_ops.list.tabs.all'))];

        foreach (['waiting', 'production', 'ready', 'overdue', 'cancellation', 'refund'] as $view) {
            $tabs[$view] = Tab::make(__('order_ops.list.tabs.'.$view))
                ->modifyQueryUsing(static fn (Builder $query): Builder => self::narrow($query, $view))
                ->badge(static fn (): ?int => self::narrow(Order::query(), $view)->count() ?: null)
                ->badgeColor(in_array($view, ['overdue', 'cancellation', 'refund'], true) ? 'danger' : 'warning');
        }

        return $tabs;
    }

    /**
     * @return list<Filter|SelectFilter>
     */
    public static function filters(): array
    {
        return [
            SelectFilter::make('payment_method')->label(__('order_ops.list.payment_method'))->multiple()
                ->options(static fn (): array => collect(PaymentMethod::cases())->mapWithKeys(static fn (PaymentMethod $method): array => [$method->value => (string) __('order_payments.methods.'.$method->value)])->all()),
            SelectFilter::make('source')->label(__('order_ops.list.channel'))
                ->options(static fn (): array => collect(OrderSource::cases())->mapWithKeys(static fn (OrderSource $source): array => [$source->value => (string) __('order_ops.list.channels.'.$source->value)])->all()),
            SelectFilter::make('zone')->attribute('zone_id')->label(__('order_ops.list.zone'))->options(static fn (): array => DB::table('zones')
                ->leftJoin('zone_translations as t', static fn (JoinClause $join) => $join->on('t.zone_id', '=', 'zones.id')->where('t.locale', app(Locales::class)->default()->code))
                ->orderBy('zones.sort_order')->orderBy('zones.id')->get(['zones.id', 'zones.code_key', 't.name'])->mapWithKeys(static fn (object $zone): array => [(int) $zone->id => (string) ($zone->name ?? $zone->code_key)])->all()),
            Filter::make('uninvoiced')->label(__('order_ops.list.uninvoiced'))->toggle()
                ->query(static fn (Builder $query): Builder => self::whereIdIn($query, app(UninvoicedOrders::class)->query()->select('orders.id'))),
        ];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private static function narrow(Builder $query, string $view): Builder
    {
        if ($view === 'cancellation') {
            return self::whereIdIn($query, PendingCancellations::orderIds());
        }

        if ($view === 'refund') {
            // Cancelled orders whose promised money is not yet paid out: the queue nobody must forget (TD-047).
            return self::whereIdIn($query, DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
                ->where('o.kind', 'refund')->where('o.status', 'pending')->where('o.operation_key', 'like', CapturedPayments::INTENT_PREFIX.'%')->select('a.order_id'));
        }

        $statuses = match ($view) {
            'waiting' => [OrderStatus::Placed],
            'production' => [OrderStatus::InProduction, OrderStatus::QualityCheck],
            'ready' => [OrderStatus::Packed],
            default => [OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed],
        };
        $query->getQuery()->whereIn('orders.status', array_map(static fn (OrderStatus $status): string => $status->value, $statuses));

        if ($view === 'overdue') {
            // Promised for a day that is over and still not handed to the carrier or the team.
            $query->getQuery()->whereNotNull('orders.promised_delivery_date')->whereDate('orders.promised_delivery_date', '<', app(ShopClock::class)->today());
        }

        return $query;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     * @template TIds of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  \Illuminate\Database\Query\Builder|Builder<TIds>  $ids
     * @return Builder<TModel>
     */
    private static function whereIdIn(Builder $query, \Illuminate\Database\Query\Builder|Builder $ids): Builder
    {
        $query->getQuery()->whereIn('orders.id', $ids instanceof Builder ? $ids->toBase() : $ids);

        return $query;
    }
}
