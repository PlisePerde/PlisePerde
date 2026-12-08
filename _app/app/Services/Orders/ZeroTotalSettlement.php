<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * An order that costs nothing needs no payment: it is confirmed in the same step and its stock is allocated (IAD-57, IAD-79).
 */
final readonly class ZeroTotalSettlement
{
    private const string REASON = 'exchange_settled';

    public function __construct(private OrderStatusTransitionService $transitions) {}

    public function settle(Order $order, User $actor, string $note): void
    {
        $this->transitions->transition($order, OrderStatus::Placed, self::REASON, 'admin', $actor->id, $note);
    }
}
