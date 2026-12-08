<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Who may cancel which order (SPR-24, Q-54): once a made-to-measure order has entered production it cannot be cancelled,
 * because the goods are cut to the customer's size. Only the explicit `cancel_order_after_production` permission
 * (administrators) can override it, with the refund amount decided by hand. Orders before production, and orders of
 * standard goods only, follow the ordinary cancellation rules.
 */
final readonly class OrderCancellationRules
{
    private const array PRODUCTION_STATUSES = [OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed];

    /**
     * @throws InvalidOrderTransitionException
     */
    public function assertAllowed(Order $order, ?int $actorId): void
    {
        if (! $this->isLockedByProduction($order)) {
            return;
        }

        $actor = $actorId === null ? null : User::query()->find($actorId);

        if (! $actor instanceof User || ! $actor->can('cancel_order_after_production')) {
            throw InvalidOrderTransitionException::cancellationRefused();
        }
    }

    public function isLockedByProduction(Order $order): bool
    {
        return in_array($order->status, self::PRODUCTION_STATUSES, true)
            && DB::table('order_items')->where('order_id', $order->id)->where('item_kind', 'made_to_measure')->exists();
    }
}
