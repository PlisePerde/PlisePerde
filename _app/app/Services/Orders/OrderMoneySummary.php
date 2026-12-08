<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Services\Payments\CapturedPayments;
use Illuminate\Support\Facades\DB;

/**
 * The money that moved for an order: what was collected and what already went back.
 */
final readonly class OrderMoneySummary
{
    public function __construct(private CapturedPayments $captured) {}

    /**
     * @return array{captured_minor: int, refunded_minor: int}
     */
    public function totals(int $orderId): array
    {
        $refunded = (int) DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('r.order_id', $orderId)->where('o.status', 'succeeded')->sum('r.amount_minor');

        return ['captured_minor' => $this->captured->capturedForOrder($orderId), 'refunded_minor' => $refunded];
    }
}
