<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Order;
use Illuminate\Support\Str;

/**
 * The management-panel address of an order is its number in lower case (`/admin/order/pp-2026-1/`, CK-008); the number is
 * ASCII, so the case change is safe. The unguessable `public_id` still opens the order and is redirected to this address.
 */
final readonly class OrderPanelAddress
{
    public function slugOf(Order $order): string
    {
        return $this->slugFor($order->order_number);
    }

    /**
     * The address segment of an order known only by its number (report rows carry no model).
     */
    public function slugFor(string $orderNumber): string
    {
        return Str::lower($orderNumber);
    }

    /**
     * The stored number an address segment stands for (order numbers are stored in capitals).
     */
    public function numberOf(string $segment): string
    {
        return Str::upper(trim($segment));
    }
}
