<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * What a customer may do about cancelling (SPR-18…SPR-20, SPR-24): an unpaid order is cancelled at once and its stock released;
 * a paid order that never entered production and has not shipped only gets a request the staff decide on. Once production has
 * started the customer can no longer ask (owner decision, ADR-0204); only staff with the permission may still cancel. From
 * `shipped` on there is nothing to cancel, the return flow applies.
 */
final readonly class CustomerOrderCancellation
{
    public const string ACTION_CANCEL = 'cancel';

    public const string ACTION_REQUEST = 'request';

    public const string ACTION_REQUESTED = 'requested';

    /** Staff refused the request; the customer is told so and the order goes on. */
    public const string ACTION_REJECTED = 'rejected';

    /** `packed` stays requestable only for ready goods that went there without production. */
    private const array REQUESTABLE = [OrderStatus::Placed, OrderStatus::Packed];

    public function __construct(private OrderStatusTransitionService $transitions, private AuditLogger $audit) {}

    /**
     * @return string|null `cancel`, `request`, `requested` (already asked), `rejected` (staff refused) or null when nothing can be done
     */
    public function action(Order $order): ?string
    {
        if ($order->status === OrderStatus::PendingPayment) {
            return self::ACTION_CANCEL;
        }

        if (! in_array($order->status, self::REQUESTABLE, true) || $this->enteredProduction($order)) {
            return null;
        }

        $request = OrderCancellationRequest::query()->where('order_id', $order->id)->first();

        return match (true) {
            ! $request instanceof OrderCancellationRequest => self::ACTION_REQUEST,
            $request->decision === OrderCancellationRequest::REJECTED => self::ACTION_REJECTED,
            default => self::ACTION_REQUESTED,
        };
    }

    /**
     * Staff record a request that came by WhatsApp or phone (SPR-19); it then waits for the same decision as a storefront one.
     */
    public function recordByStaff(Order $order, string $channel, string $reason, User $actor): bool
    {
        if (! in_array($channel, OrderCancellationRequest::STAFF_CHANNELS, true) || trim($reason) === '') {
            return false;
        }

        return $this->request($order, $reason, $channel, $actor);
    }

    /**
     * Refuses the waiting request; the order keeps its status. Approval is OrderCancellation::cancel(), which closes the request.
     *
     * @return bool false when no request waits for a decision
     */
    public function reject(Order $order, User $actor, string $note): bool
    {
        if (trim($note) === '') {
            return false;
        }

        $closed = OrderCancellationRequest::query()->where('order_id', $order->id)->whereNull('decision')
            ->update(['decision' => OrderCancellationRequest::REJECTED, 'decision_note' => trim($note), 'decided_by_user_id' => $actor->id, 'decided_at' => now()]);

        if ($closed === 0) {
            return false;
        }

        $this->audit->record('orders', 'cancellation_request_rejected', 'Cancellation request rejected', ['order' => $order->public_id, 'note' => trim($note)], $order, $actor);

        return true;
    }

    private function enteredProduction(Order $order): bool
    {
        return DB::table('order_status_history')->where('order_id', $order->id)->where('to_status', OrderStatus::InProduction->value)->exists();
    }

    /**
     * Cancels an unpaid order and releases its reservations in one transaction.
     *
     * @throws InvalidOrderTransitionException when the order is no longer unpaid
     */
    public function cancelUnpaid(Order $order, ?int $userId): void
    {
        DB::transaction(function () use ($order, $userId): void {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::PendingPayment || DB::table('payment_attempts')->where('order_id', $locked->id)->whereIn('status', ['processing', 'unknown', 'requires_action'])->exists()) {
                throw InvalidOrderTransitionException::notAllowed($locked->status->value, OrderStatus::Cancelled->value);
            }

            $this->transitions->transition($locked, OrderStatus::Cancelled, 'customer_cancelled', OrderActor::Customer->value, $userId);
        });
    }

    /**
     * Records the request; asking twice changes nothing. Returns false when the order is not in a state that takes a request.
     */
    public function request(Order $order, ?string $reason, string $channel = OrderCancellationRequest::STOREFRONT, ?User $actor = null): bool
    {
        if ($this->action($order) !== self::ACTION_REQUEST) {
            return false;
        }

        try {
            OrderCancellationRequest::query()->create(['order_id' => $order->id, 'channel' => $channel, 'reason' => $reason === null || trim($reason) === '' ? null : mb_substr(trim($reason), 0, 500), 'created_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            return true;
        }

        $this->audit->record('orders', 'cancellation_requested', 'Customer asked to cancel the order', ['order' => $order->public_id, 'channel' => $channel], $order, $actor);

        return true;
    }
}
