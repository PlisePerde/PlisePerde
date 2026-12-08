<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Order;
use App\Services\Payments\TransferUnderReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cancels unpaid orders whose payment window passed (SPR-14) and returns their stock. An order with a payment that
 * is still being resolved is left alone: a late capture must find it open (SPY-05). So is an order whose bank transfer is under review (ODM-34).
 *
 * Every order is decided again under its row lock, the lock a starting payment takes too: a payment that began a moment
 * before the expiry is seen and the order is left open, one that begins a moment after finds the order closed (AC-DB-10).
 */
final readonly class PendingOrderExpiry
{
    private const array UNRESOLVED_ATTEMPTS = ['processing', 'unknown', 'requires_action'];

    public function __construct(private OrderStatusTransitionService $transitions) {}

    public function cancelExpired(): int
    {
        $cancelled = 0;

        $this->expired()->orderBy('id')->pluck('id')->each(function (int $orderId) use (&$cancelled): void {
            $cancelled += $this->cancel($orderId) ? 1 : 0;
        });

        return $cancelled;
    }

    /**
     * Unpaid orders a payment may still reach: the payment window is open, or an attempt is still being resolved (AC-DB-10).
     *
     * @return Builder<Order>
     */
    public static function stillPayableOrderIds(): Builder
    {
        return Order::query()->where('status', OrderStatus::PendingPayment)->where(static fn (Builder $query) => $query->where('payment_due_at', '>=', now())
            ->orWhereExists(static fn ($attempts) => $attempts->selectRaw('1')->from('payment_attempts')->whereColumn('payment_attempts.order_id', 'orders.id')->whereIn('payment_attempts.status', self::UNRESOLVED_ATTEMPTS)))->select('id');
    }

    /**
     * The status change gives the stock back in the same transaction: a cancelled order never keeps a reservation.
     */
    private function cancel(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $order = $this->expired()->lockForUpdate()->find($orderId);

            if (! $order instanceof Order || DB::table('payment_attempts')->where('order_id', $order->id)->whereIn('status', self::UNRESOLVED_ATTEMPTS)->exists()) {
                return false;
            }

            try {
                $this->transitions->transition($order, OrderStatus::Cancelled, 'payment_expired', 'system');
            } catch (InvalidOrderTransitionException) {
                return false;
            }

            return true;
        });
    }

    /**
     * @return Builder<Order>
     */
    private function expired(): Builder
    {
        return Order::query()->where('status', OrderStatus::PendingPayment)->whereNotNull('payment_due_at')->where('payment_due_at', '<', now())->whereNotIn('id', TransferUnderReview::orderIds());
    }
}
