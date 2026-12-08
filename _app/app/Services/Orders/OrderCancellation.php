<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\OrderTransitionReason;
use App\Enums\RefundReason;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use App\Services\Payments\CancellationRefunds;
use App\Services\Payments\CapturedPayments;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The one approved cancellation by staff (SPR-21, SPR-24). One transaction: the order becomes `cancelled` (the transition
 * releases the held stock, closes the open workshop jobs and the waiting offline payments and writes history and outbox) and the
 * refund intent of the collected money is written. Before production the whole remaining collection is refunded; once production
 * started the system computes nothing and staff enter the amount, which needs the after-production permission. A card refund is
 * sent right after the commit when the person may process refunds; otherwise it waits for somebody who may (ROL-07).
 */
final readonly class OrderCancellation
{
    public function __construct(
        private OrderStatusTransitionService $transitions,
        private OrderCancellationRules $rules,
        private CapturedPayments $captured,
        private CancellationRefunds $refunds,
    ) {}

    /**
     * Whether this person may cancel this order now: the permission, a status that can still be cancelled and, once production
     * started, the after-production permission (SPR-24).
     */
    public function isPossibleFor(Order $order, User $actor): bool
    {
        return $actor->can('cancel_order') && $order->status->canMoveTo(OrderStatus::Cancelled)
            && (! $this->rules->isLockedByProduction($order) || $actor->can('cancel_order_after_production'));
    }

    /**
     * What the form shows: whether staff must enter the amount, and the money still collected.
     *
     * @return array{entered_by_staff: bool, available_minor: int}
     */
    public function refundPlan(Order $order): array
    {
        $available = $this->captured->availableForOrder($order->id);

        return ['entered_by_staff' => $available > 0 && $this->rules->isLockedByProduction($order), 'available_minor' => $available];
    }

    /**
     * @param  int|null  $refundMinor  required (0 allowed) once production started and money was collected; otherwise null
     *
     * @throws InvalidOrderTransitionException the order cannot be cancelled by this person now
     * @throws RefundNotAllowedException the amount is missing or out of range
     */
    public function cancel(Order $order, User $actor, OrderTransitionReason $reason, string $note, ?int $refundMinor = null): Order
    {
        $operations = [];

        $cancelled = DB::transaction(function () use ($order, $actor, $reason, $note, $refundMinor, &$operations): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $actor->can('cancel_order') || ! $locked->status->canMoveTo(OrderStatus::Cancelled)) {
                throw InvalidOrderTransitionException::notAllowed($locked->status->value, OrderStatus::Cancelled->value);
            }

            $plan = $this->refundPlan($locked);

            if ($plan['entered_by_staff'] ? $refundMinor === null : ($refundMinor !== null && $refundMinor !== $plan['available_minor'])) {
                throw RefundNotAllowedException::amountOutOfRange();
            }

            $result = $this->transitions->transition($locked, OrderStatus::Cancelled, $reason->value, 'admin', $actor->id, $note);
            $operations = $this->refunds->open($result, $plan['entered_by_staff'] ? (int) $refundMinor : $plan['available_minor'], RefundReason::Cancellation, $actor->id);
            $this->closeRequest($locked->id, $actor->id, $note);

            return $result;
        });

        $this->sendCardRefunds($cancelled->id, $operations, $actor);

        return $cancelled;
    }

    private function closeRequest(int $orderId, int $actorId, string $note): void
    {
        OrderCancellationRequest::query()->where('order_id', $orderId)->whereNull('decision')
            ->update(['decision' => OrderCancellationRequest::APPROVED, 'decision_note' => $note, 'decided_by_user_id' => $actorId, 'decided_at' => now()]);
    }

    /**
     * @param  list<int>  $operations
     */
    private function sendCardRefunds(int $orderId, array $operations, User $actor): void
    {
        if (! $actor->can('process_refund')) {
            return;
        }

        foreach ($this->refunds->pending($orderId)->whereIn('id', $operations)->where('needs_bank_details', false) as $intent) {
            DB::afterCommit(function () use ($intent, $actor): void {
                try {
                    $this->refunds->send((int) $intent->id, $actor);
                } catch (Throwable $exception) {
                    // The cancellation stands; the intent stays pending or unknown and is retried from the order or by reconciliation.
                    report($exception);
                }
            });
        }
    }
}
