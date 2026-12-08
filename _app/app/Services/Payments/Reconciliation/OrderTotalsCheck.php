<?php

declare(strict_types=1);

namespace App\Services\Payments\Reconciliation;

use App\Data\Payments\PaymentFinding;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Services\Payments\CapturedPayments;
use App\Services\Payments\RefundService;
use Illuminate\Support\Facades\DB;

/**
 * Money held for a sold order matches what it costs (schema/payments.md §5, ODM-43a): collections minus the refunds that only
 * correct the money (double or late captures, overpayments, measurement drops) and the promised overpayment refunds equal the
 * order total plus the instalment fee. A team measurement that raised the total shows here until staff collect the difference. Returns and other business refunds
 * lower what the shop keeps and are not compared here. A cancelled order's money is either refunded or promised.
 */
final readonly class OrderTotalsCheck implements ReconciliationCheck
{
    public function __construct(private CapturedPayments $captured) {}

    public function key(): string
    {
        return PaymentFinding::ORDER_TOTALS;
    }

    public function differences(): array
    {
        $orders = DB::table('orders')->whereIn('id', DB::table('payment_attempts')->select('order_id')->where('status', 'succeeded'))
            ->whereIn('status', OrderStatus::soldValues())->orderBy('id')->get(['id', 'total_minor']);
        $findings = [];

        foreach ($orders as $order) {
            $collected = $this->captured->capturedForOrder((int) $order->id);

            if ($collected === 0) {
                continue;
            }

            $kept = $collected - $this->correctingRefunds((int) $order->id) - $this->promisedOverpayments((int) $order->id);
            $expected = (int) $order->total_minor + (int) DB::table('payment_attempts')->where('order_id', $order->id)->where('status', 'succeeded')->sum('installment_fee_minor');

            if ($kept !== $expected) {
                $findings[] = new PaymentFinding($this->key(), 'order:'.$order->id, PaymentFinding::detail('order_totals'), $expected, $kept);
            }
        }

        return ['checked' => $orders->count(), 'findings' => $findings];
    }

    private function correctingRefunds(int $orderId): int
    {
        return (int) DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('r.order_id', $orderId)->whereIn('o.status', RefundService::COMMITTED_STATUSES)
            ->whereIn('r.reason_code', [RefundReason::DuplicateCapture->value, RefundReason::LatePaymentCompensation->value, RefundReason::Overpayment->value, RefundReason::MeasurementAdjustment->value])
            ->sum('r.amount_minor');
    }

    private function promisedOverpayments(int $orderId): int
    {
        return (int) DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->leftJoin('refunds as r', 'r.refund_operation_id', '=', 'o.id')
            ->whereNull('r.id')->where('a.order_id', $orderId)->where('o.status', 'pending')
            ->where('o.operation_key', 'like', CapturedPayments::INTENT_PREFIX.RefundReason::Overpayment->value.':%')
            ->sum('o.amount_minor');
    }
}
