<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\RefundReason;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Services\Pricing\Allocation;
use Illuminate\Support\Facades\DB;

/**
 * The per-line side of a refund (ODM-44, ODM-45), the only writer of `refund_items`. A line is never refunded above what it sold
 * for, counting every earlier refund that moved or may still move money (IAD-36). Each row carries the tax inside its amount in
 * the line's own proportion; the refund that pays the line out in full takes the remaining tax, so the shares add up to the stored
 * tax to the minor unit (IAD-39). Shipping goes to the refund's shipping columns. A measurement adjustment is the correction of the
 * line itself (its total already dropped), so it neither counts against nor is limited by the line ceiling.
 */
final class RefundLines
{
    /**
     * Spreads a whole-order amount over the lines and the shipping charge in proportion to what each can still give back.
     *
     * @return array{items: array<int, int>, shipping_minor: int, shipping_tax_minor: int}
     */
    public function allocate(int $orderId, int $amountMinor): array
    {
        $items = DB::table('order_items')->where('order_id', $orderId)->orderBy('line_no')->get(['id', 'total_minor']);
        $refunded = $this->refundedByLine($orderId);
        $remaining = $items->mapWithKeys(static fn (object $item): array => [(int) $item->id => max(0, (int) $item->total_minor - ($refunded[(int) $item->id]['amount'] ?? 0))])->all();
        [$shippingGross, $shippingTax] = $this->shippingCharge($orderId);
        $shippingLeft = max(0, $shippingGross - $this->refundedShipping($orderId));
        $ratios = [...array_values($remaining), $shippingLeft];
        $capacity = array_sum($ratios);

        if ($capacity <= 0 || $amountMinor <= 0) {
            return ['items' => [], 'shipping_minor' => 0, 'shipping_tax_minor' => 0];
        }

        $shares = Allocation::byRatios(min($amountMinor, $capacity), $ratios);
        $shipping = (int) array_pop($shares);

        return [
            'items' => array_filter(array_combine(array_keys($remaining), $shares), static fn (int $share): bool => $share > 0),
            'shipping_minor' => $shipping,
            'shipping_tax_minor' => $shippingGross === 0 ? 0 : $this->share($shipping, $shippingTax, $shippingGross),
        ];
    }

    /**
     * Writes the line rows of a refund under the order lock the caller holds.
     *
     * @param  array<int, int>  $itemAmounts  order_item_id => refunded amount, tax included
     * @param  array<int, int>  $quantities  order_item_id => returned pieces; a line paid out in full defaults to all its pieces
     *
     * @throws RefundNotAllowedException a line would get back more than it sold for
     */
    public function write(int $refundId, int $orderId, array $itemAmounts, string $reasonCode, array $quantities = []): void
    {
        $adjustment = $reasonCode === RefundReason::MeasurementAdjustment->value;
        $refunded = $this->refundedByLine($orderId, $refundId);

        foreach ($itemAmounts as $itemId => $amount) {
            // A line that carries no share of the refund (free item, rounding remainder) has no row: the table requires a positive amount.
            if ($amount <= 0) {
                continue;
            }

            $item = DB::table('order_items')->where('order_id', $orderId)->where('id', $itemId)->first(['total_minor', 'tax_minor', 'quantity']);
            $earlier = $refunded[$itemId] ?? ['amount' => 0, 'tax' => 0];

            if ($item === null || (! $adjustment && (int) $item->total_minor < $earlier['amount'] + $amount)) {
                throw RefundNotAllowedException::exceedsLine((int) $itemId);
            }

            $paysLineOut = ! $adjustment && (int) $item->total_minor === $earlier['amount'] + $amount;
            $tax = $paysLineOut
                ? max(0, (int) $item->tax_minor - $earlier['tax'])
                : intdiv((int) $item->tax_minor * $amount, max(1, (int) $item->total_minor));

            DB::table('refund_items')->insert([
                'refund_id' => $refundId, 'order_id' => $orderId, 'order_item_id' => $itemId,
                'quantity' => $quantities[$itemId] ?? ($amount === (int) $item->total_minor ? (int) $item->quantity : null),
                'amount_minor' => $amount, 'tax_minor' => min($tax, $amount),
            ]);
        }
    }

    /**
     * @return array<int, array{amount: int, tax: int}> order_item_id => already refunded or on its way
     */
    private function refundedByLine(int $orderId, ?int $exceptRefundId = null): array
    {
        return DB::table('refund_items as i')
            ->join('refunds as r', 'r.id', '=', 'i.refund_id')
            ->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('i.order_id', $orderId)->whereIn('o.status', RefundService::COMMITTED_STATUSES)
            ->where('r.reason_code', '<>', RefundReason::MeasurementAdjustment->value)
            ->when($exceptRefundId !== null, static fn ($query) => $query->where('r.id', '<>', $exceptRefundId))
            ->groupBy('i.order_item_id')
            ->selectRaw('i.order_item_id as item_id, SUM(i.amount_minor) as amount, SUM(i.tax_minor) as tax')
            ->get()
            ->mapWithKeys(static fn (object $row): array => [(int) $row->item_id => ['amount' => (int) $row->amount, 'tax' => (int) $row->tax]])
            ->all();
    }

    private function refundedShipping(int $orderId): int
    {
        return (int) DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('r.order_id', $orderId)->whereIn('o.status', RefundService::COMMITTED_STATUSES)->sum('r.shipping_refund_minor');
    }

    /**
     * @return array{int, int} what the customer paid for shipping, tax included, and the tax inside it
     */
    private function shippingCharge(int $orderId): array
    {
        $order = DB::table('orders')->where('id', $orderId)->first(['total_minor', 'cash_on_delivery_fee_minor']);
        $lines = (int) DB::table('order_items')->where('order_id', $orderId)->sum('total_minor');
        $gross = max(0, (int) ($order->total_minor ?? 0) - $lines - (int) ($order->cash_on_delivery_fee_minor ?? 0));
        $tax = (int) DB::table('order_shipping_tax_lines')->where('order_id', $orderId)->sum('tax_minor');

        return [$gross, min($gross, $tax)];
    }

    /**
     * Half-up share of $part in proportion $numerator / $denominator, with integer maths only.
     */
    private function share(int $part, int $numerator, int $denominator): int
    {
        return intdiv($part * $numerator * 2 + $denominator, 2 * $denominator);
    }
}
