<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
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

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.product_id', $productIds)
            ->whereNotIn('orders.status', [OrderStatus::PendingPayment->value, OrderStatus::Cancelled->value])
            ->where('order_items.created_at', '>=', CarbonImmutable::now()->subDays($days))
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id as product_id, sum(order_items.quantity) - sum(coalesce((select sum(return_items.quantity) from return_items where return_items.order_item_id = order_items.id and exists (select 1 from refunds where refunds.return_id = return_items.return_id)), 0)) as total')
            ->pluck('total', 'product_id')
            ->map(static fn (mixed $total): int => max(0, (int) $total))
            ->all();
    }
}
