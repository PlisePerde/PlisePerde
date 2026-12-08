<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Units sold per product over the last N days, from placed (not cancelled, not unpaid) orders, less the units that came back with a refund (ADR-0120). One definition of "selling well" for the best-seller sort and the search ranking.
 */
final readonly class SoldQuantities
{
    /**
     * @param  list<int>  $productIds
     * @return array<int, int> product id => units
     */
    public function for(array $productIds, int $days): array
    {
        if ($productIds === []) {
            return [];
        }

        // Units that came back with a refund, summed per order line in a joined table: MariaDB refuses an aggregate over a subquery that holds an aggregate.
        $returned = DB::table('return_items')
            ->selectRaw('return_items.order_item_id, sum(return_items.quantity) as returned_quantity')
            ->whereExists(static fn (Builder $refund): Builder => $refund->selectRaw('1')->from('refunds')->whereColumn('refunds.return_id', 'return_items.return_id'))
            ->groupBy('return_items.order_item_id');

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoinSub($returned, 'returned', 'returned.order_item_id', '=', 'order_items.id')
            ->whereIn('order_items.product_id', $productIds)
            ->whereNotIn('orders.status', [OrderStatus::PendingPayment->value, OrderStatus::Cancelled->value])
            ->where('order_items.created_at', '>=', CarbonImmutable::now()->subDays($days))
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id as product_id, sum(order_items.quantity) - sum(coalesce(returned.returned_quantity, 0)) as total')
            ->pluck('total', 'product_id')
            ->map(static fn (mixed $total): int => max(0, (int) $total))
            ->all();
    }
}
