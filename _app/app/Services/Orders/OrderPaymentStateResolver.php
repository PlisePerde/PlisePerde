<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderPaymentState;
use App\Models\Order;
use App\Services\Payments\BankTransferBalance;
use App\Services\Payments\CapturedPayments;
use Illuminate\Support\Facades\DB;

/**
 * The payment state shown on the order (payments.md §3), derived from the attempts and the refunds, never stored. An attempt whose
 * result is still unknown reads "being checked" so the customer does not pay twice (SPY-04).
 */
final readonly class OrderPaymentStateResolver
{
    public function __construct(private OrderMoneySummary $money) {}

    public function for(Order $order): OrderPaymentState
    {
        ['captured_minor' => $captured, 'refunded_minor' => $refunded] = $this->money->totals($order->id);

        if ($refunded === 0 && $captured > 0 && app(BankTransferBalance::class)->due($order->id) > 0) {
            return OrderPaymentState::DepositReceived;
        }

        // A short cash-on-delivery collection is not a received payment yet (ODM-38a).
        if ($captured > $refunded && $this->hasPendingRefundIntent($order->id)) {
            return OrderPaymentState::RefundPending;
        }

        if ($captured > 0 && ($refunded > 0 || ! $this->isShortCashCollection($order, $captured))) {
            return match (true) {
                $refunded >= $captured => OrderPaymentState::Refunded,
                $refunded > 0 => OrderPaymentState::PartiallyRefunded,
                default => OrderPaymentState::Received,
            };
        }

        if (DB::table('payment_attempts')->where('order_id', $order->id)->where('status', 'unknown')->exists()) {
            return OrderPaymentState::Checking;
        }

        $latest = DB::table('payment_attempts')->where('order_id', $order->id)->orderByDesc('attempt_no')->value('status');

        return $latest === 'failed' ? OrderPaymentState::Failed : OrderPaymentState::Awaiting;
    }

    /**
     * A refund promised by a cancellation or an overpayment and still waiting for its transfer (CapturedPayments::INTENT_PREFIX).
     */
    private function hasPendingRefundIntent(int $orderId): bool
    {
        return DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->where('a.order_id', $orderId)->where('o.kind', 'refund')->where('o.status', 'pending')
            ->where('o.operation_key', 'like', CapturedPayments::INTENT_PREFIX.'%')->exists();
    }

    private function isShortCashCollection(Order $order, int $captured): bool
    {
        return $captured < $order->total_minor && DB::table('payment_attempts')->where('order_id', $order->id)->where('provider', 'cash_on_delivery')->where('status', 'pending')->exists();
    }

    /**
     * Why the latest attempt failed, while no other attempt is open; null otherwise.
     */
    public function latestFailureCode(Order $order): ?string
    {
        $latest = DB::table('payment_attempts')->where('order_id', $order->id)->orderByDesc('attempt_no')->first(['status', 'failure_code']);

        return $latest !== null && $latest->status === 'failed' ? (string) ($latest->failure_code ?? 'declined') : null;
    }
}
