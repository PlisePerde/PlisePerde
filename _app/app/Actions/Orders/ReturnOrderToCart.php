<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\OrderActor;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\OrderTransitionReason;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Cart;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Services\Cart\CartLineCopier;
use App\Services\Cart\CurrentCart;
use App\Services\Inventory\InventoryLedger;
use App\Services\Orders\OrderStatusTransitionService;
use Illuminate\Support\Facades\DB;

/**
 * "Back to the cart and edit" (SPT-39): an unpaid card order of the shop's own payment page is cancelled (`customer_edit`), its
 * reservations are released and its lines are copied into the visitor's open cart, all in one transaction. An order whose
 * payment may still arrive (a card session in progress or of unknown outcome) is refused.
 */
final readonly class ReturnOrderToCart
{
    private const array OPEN_PAYMENT_STATUSES = ['processing', 'unknown', 'requires_action'];

    public function __construct(
        private OrderStatusTransitionService $transitions,
        private InventoryLedger $ledger,
        private CurrentCart $carts,
        private CartLineCopier $copier,
    ) {}

    public function isOffered(Order $order): bool
    {
        return $order->status === OrderStatus::PendingPayment
            && $order->payment_method->isCard()
            && OrderSource::tryFrom((string) $order->getAttribute('source')) === OrderSource::Storefront
            && $order->getAttribute('cart_id') !== null
            && ! DB::table('payment_attempts')->where('order_id', $order->id)->whereIn('status', self::OPEN_PAYMENT_STATUSES)->exists();
    }

    /**
     * @return Cart the cart that now holds the order's lines
     *
     * @throws InvalidOrderTransitionException when the order can no longer go back to the cart
     */
    public function handle(Order $order, ?int $userId): Cart
    {
        $target = $this->carts->forWriting()['cart'];

        return DB::transaction(function () use ($order, $userId, $target): Cart {
            // The cart before the order, as in the global lock order (DBA-17).
            Cart::query()->whereKey($target->id)->lockForUpdate()->first();
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $this->isOffered($locked)) {
                throw InvalidOrderTransitionException::notAllowed($locked->status->value, OrderStatus::Cancelled->value);
            }

            $this->transitions->transition($locked, OrderStatus::Cancelled, OrderTransitionReason::CustomerEdit->value, OrderActor::Customer->value, $userId);
            InventoryReservation::query()->where('order_id', $locked->id)->whereNull('closed_at')->each(fn (InventoryReservation $reservation) => $this->ledger->release($reservation, 'release:order:'.$locked->id.':'.$reservation->id));
            $this->copier->copy((int) $locked->getAttribute('cart_id'), $target);

            return $target;
        });
    }
}
