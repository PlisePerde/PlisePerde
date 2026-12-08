<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\RefundReason;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What was really given back for sold orders, for the reports that show sales: only refunds that succeeded. A refund of a
 * measurement difference is left out, because the order lines were already priced again and carry the lower amount.
 */
final class RefundedAmounts
{
    /**
     * @param  array<int, int|string>  $orderItemIds
     * @return array<int, int> order_item_id => refunded amount without VAT, in the order's currency
     */
    public function netByLine(array $orderItemIds): array
    {
        return $this->refunds()->join('refund_items as i', 'i.refund_id', '=', 'r.id')->whereIn('i.order_item_id', $orderItemIds)
            ->groupBy('i.order_item_id')->selectRaw('i.order_item_id as id, SUM(i.amount_minor - i.tax_minor) as amount')
            ->pluck('amount', 'id')->map(static fn (mixed $amount): int => (int) $amount)->all();
    }

    /**
     * @param  array<int, int|string>  $orderIds
     * @return array<int, int> order_id => refunded amount, VAT and shipping included
     */
    public function grossByOrder(array $orderIds): array
    {
        return $this->refunds()->whereIn('r.order_id', $orderIds)->groupBy('r.order_id')->selectRaw('r.order_id as id, SUM(r.amount_minor) as amount')
            ->pluck('amount', 'id')->map(static fn (mixed $amount): int => (int) $amount)->all();
    }

    private function refunds(): Builder
    {
        return DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('o.status', 'succeeded')->where('r.reason_code', '<>', RefundReason::MeasurementAdjustment->value);
    }
}
