<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\DerivedOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Shipping\OrderShipments;
use Illuminate\Support\Facades\DB;

/**
 * The statuses orders.md §2 derives from shipments, refunds and the history; none of them is ever written to `orders.status`.
 */
final readonly class DerivedOrderStatusResolver
{
    public function __construct(private OrderMoneySummary $money, private OrderShipments $shipments) {}

    public function for(Order $order): ?DerivedOrderStatus
    {
        ['captured_minor' => $captured, 'refunded_minor' => $refunded] = $this->money->totals($order->id);

        if ($refunded > 0 && $captured > 0) {
            return $refunded >= $captured ? DerivedOrderStatus::Refunded : DerivedOrderStatus::PartiallyRefunded;
        }

        if ($order->status === OrderStatus::Cancelled && $this->cancellationReason($order->id) === OrderStatusTransitionService::REASON_PAYMENT_EXPIRED) {
            return DerivedOrderStatus::PaymentExpired;
        }

        if ($order->status === OrderStatus::Shipped && $this->shipments->unshipped($order->id) !== []) {
            return DerivedOrderStatus::PartiallyShipped;
        }

        return null;
    }

    public function cancellationReason(int $orderId): ?string
    {
        $reason = DB::table('order_status_history')->where('order_id', $orderId)->where('to_status', OrderStatus::Cancelled->value)->orderByDesc('id')->value('reason_code');

        return is_string($reason) ? $reason : null;
    }
}
