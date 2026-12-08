<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Data\Returns\ShippingRefund;
use App\Enums\ProductType;
use App\Enums\ReturnReason;
use App\Enums\ReturnServiceDecision;
use App\Enums\ReturnStatus;
use App\Services\Payments\RefundService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What the lines of a return are worth, in minor units (returns-warranty.md §4). A partial return takes the cumulative floor
 * share of the stored line value — the discount and tax already spread over the line — so the shares of successive returns add up
 * exactly and the return that brings back the last piece gets the remaining kuruş (IAD-39). A service line staff decided to keep
 * is worth nothing (IAD-41).
 */
final readonly class ReturnShares
{
    /**
     * @param  'total_minor'|'net_minor'  $column
     * @return array<int, int> order_item_id => minor units
     */
    public function lines(int $returnId, string $column): array
    {
        $amounts = [];

        foreach (DB::table('return_items')->where('return_id', $returnId)->get() as $line) {
            if ($line->service_decision === ReturnServiceDecision::Keep->value) {
                continue;
            }

            $item = DB::table('order_items')->where('id', $line->order_item_id)->firstOrFail(['id', 'quantity', $column]);
            $earlier = $this->consumedBefore((int) $item->id, $returnId);
            $amounts[(int) $item->id] = $this->cumulative((int) $item->{$column}, $earlier + (int) $line->quantity, (int) $item->quantity)
                - $this->cumulative((int) $item->{$column}, $earlier, (int) $item->quantity);
        }

        return $amounts;
    }

    /**
     * @return array<int, int> order_item_id => returned pieces
     */
    public function quantities(int $returnId): array
    {
        return DB::table('return_items')->where('return_id', $returnId)->pluck('quantity', 'order_item_id')->map(intval(...))->all();
    }

    /**
     * Whether this return pays the outbound delivery cost back: what staff decided with a reason (IAD-47), and while nobody decided,
     * yes for a withdrawal that completes the return of every product of the order (distance sales contract 7.4).
     */
    public function outboundDecision(stdClass $return): bool
    {
        return $return->refund_outbound_shipping === null ? $this->completesFullWithdrawal($return) : (bool) $return->refund_outbound_shipping;
    }

    /**
     * Whether every product of the order (services aside) comes back by withdrawal once this request is counted, together with the
     * earlier withdrawal requests still running or settled. Only the request that completes the whole counts, never an earlier one.
     */
    public function completesFullWithdrawal(stdClass $return): bool
    {
        if ($return->reason_code !== ReturnReason::Withdrawal->value) {
            return false;
        }

        $goods = DB::table('order_items')->where('order_id', $return->order_id)->where('item_kind', '<>', ProductType::Service->value)->get(['id', 'quantity']);

        if ($goods->isEmpty()) {
            return false;
        }

        $returned = DB::table('return_items as ri')->join('returns as t', 't.id', '=', 'ri.return_id')
            ->where('t.order_id', $return->order_id)->where('t.reason_code', ReturnReason::Withdrawal->value)->where('t.id', '<=', $return->id)
            ->whereNotIn('t.status', [ReturnStatus::Rejected->value, ReturnStatus::CancelledByCustomer->value])
            // A request closed without money or exchange (the parcel never came) returned nothing.
            ->where(static fn (Builder $query): Builder => $query->where('t.status', '<>', ReturnStatus::Closed->value)->orWhereNotNull('t.exchange_order_id')
                ->orWhereExists(static fn (Builder $refund): Builder => $refund->from('refunds')->whereColumn('refunds.return_id', 't.id')))
            ->groupBy('ri.order_item_id')->selectRaw('ri.order_item_id, sum(ri.quantity) as pieces')->pluck('pieces', 'order_item_id');

        return $goods->every(static fn (stdClass $item): bool => (int) ($returned[$item->id] ?? 0) >= (int) $item->quantity);
    }

    /**
     * Writes the default down when money starts to move, so a later request cannot change what this one paid.
     */
    public function settleOutboundDefault(stdClass $return): void
    {
        if ($return->refund_outbound_shipping === null && $this->completesFullWithdrawal($return)) {
            DB::table('returns')->where('id', $return->id)->whereNull('refund_outbound_shipping')
                ->update(['refund_outbound_shipping' => true, 'refund_outbound_shipping_note' => (string) __('consumer_rights_admin.full_withdrawal_note', [], 'tr'), 'updated_at' => now()]);
        }
    }

    /**
     * The outbound delivery cost still to be paid back for this return: nothing unless it is paid back (outboundDecision), and never
     * more than the order charged less what earlier refunds already returned (IAD-40). A form that has not saved its decision yet asks
     * with `$refundOutbound` what the amount would be if staff chose so.
     */
    public function shipping(stdClass $return, ?bool $refundOutbound = null): ShippingRefund
    {
        if (! ($refundOutbound ?? $this->outboundDecision($return))) {
            return new ShippingRefund;
        }

        $order = DB::table('orders')->where('id', $return->order_id)->firstOrFail(['shipping_net_minor']);
        $tax = (int) DB::table('order_shipping_tax_lines')->where('order_id', $return->order_id)->sum('tax_minor');
        $refunded = $this->committedRefunds()->where('r.order_id', $return->order_id)->where(static fn (Builder $query): Builder => $query->whereNull('r.return_id')->orWhere('r.return_id', '!=', $return->id));
        $grossBack = (int) (clone $refunded)->sum('r.shipping_refund_minor');
        $taxBack = (int) (clone $refunded)->sum('r.shipping_tax_refund_minor');
        $gross = max(0, (int) $order->shipping_net_minor + $tax - $grossBack);

        return new ShippingRefund($gross, min($gross, max(0, $tax - $taxBack)));
    }

    /**
     * Pieces of a line that other returns have already turned into money or into an exchange.
     */
    private function consumedBefore(int $itemId, int $returnId): int
    {
        return (int) DB::table('return_items as ri')->join('returns as t', 't.id', '=', 'ri.return_id')->where('ri.order_item_id', $itemId)->where('t.id', '!=', $returnId)
            ->where(static fn (Builder $query): Builder => $query->whereNotNull('t.exchange_order_id')
                ->orWhereExists(static fn (Builder $refund): Builder => $refund->from('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
                    ->whereIn('o.status', RefundService::COMMITTED_STATUSES)->whereColumn('r.return_id', 't.id')))
            ->sum('ri.quantity');
    }

    private function cumulative(int $value, int $pieces, int $quantity): int
    {
        return $pieces >= $quantity ? $value : intdiv($value * $pieces, $quantity);
    }

    private function committedRefunds(): Builder
    {
        return DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')->whereIn('o.status', RefundService::COMMITTED_STATUSES);
    }
}
