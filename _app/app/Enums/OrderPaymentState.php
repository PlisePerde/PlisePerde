<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What the customer and the staff read about an order's money, derived from its attempts and refunds (payments.md §3).
 */
enum OrderPaymentState: string
{
    case Awaiting = 'awaiting';
    case Received = 'received';
    case Failed = 'failed';
    case Checking = 'checking';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';
    /** Money was collected and the order is cancelled; the refund is promised and not yet paid out (TD-047). */
    /** A bank transfer was approved as a deposit; the rest is still owed (TD-008). */
    case DepositReceived = 'deposit_received';
    case RefundPending = 'refund_pending';

    public function label(?string $locale = null): string
    {
        return (string) __('order_page.payment_state.'.$this->value, [], $locale);
    }
}
