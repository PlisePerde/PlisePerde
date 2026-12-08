<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Authorization\OrderTransitionAuthority;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Enums\ProductType;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Outbox\Outbox;
use App\Services\Production\MaterialCut;
use App\Services\Production\ProductionJobOpener;
use App\Services\Production\PromisedDateFinalisation;
use App\Services\Promotions\PromotionRedemptionRelease;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of orders.status (SPR-04): a conditional update on status and version plus a history row in one
 * transaction. A transition outside the table, or one that lost a race, is refused.
 */
final readonly class OrderStatusTransitionService
{
    /**
     * The one cancellation allowed after shipping: the customer refused a cash-on-delivery parcel (ODM-39, SPR-20 exception).
     */
    public const string REASON_COD_REFUSED = 'cod_refused';

    /**
     * The payment window of an unpaid order ran out (SPR-14).
     */
    public const string REASON_PAYMENT_EXPIRED = 'payment_expired';

    private const array AUTOMATIC_CANCELLATION_NOTES = [
        self::REASON_PAYMENT_EXPIRED => 'The payment window of the order expired.',
        'customer_cancelled' => 'The customer cancelled the unpaid order.',
    ];

    public function __construct(
        private Outbox $outbox,
        private ProductionJobOpener $production,
        private OrderCancellationRules $cancellation,
        private PromotionRedemptionRelease $redemptions,
        private OrderStockHold $stock,
        private OpenOfflinePayments $offlinePayments,
        private AuditLogger $audit,
        private MaterialCut $cut,
        private PromisedDateFinalisation $promisedDate,
    ) {}

    /**
     * @param  array<string, mixed>  $extra  additional order columns changed with the status (placed_at, cancelled_at…)
     */
    public function transition(Order $order, OrderStatus $to, string $reasonCode, string $actorType, ?int $actorId = null, ?string $note = null, array $extra = []): Order
    {
        if ($actorType === OrderActor::Admin->value && ($note === null || trim($note) === '')) {
            throw InvalidOrderTransitionException::reasonRequired();
        }

        // SPR-07: every cancellation carries a note, also the ones no person typed one for.
        if ($to === OrderStatus::Cancelled && ($note === null || trim($note) === '')) {
            $note = self::AUTOMATIC_CANCELLATION_NOTES[$reasonCode] ?? 'Cancelled: '.$reasonCode.'.';
        }
        $this->assertRoleMayMove($order->status, $to, $actorType, $actorId);

        return DB::transaction(function () use ($order, $to, $reasonCode, $actorType, $actorId, $note, $extra): Order {
            $now = now();
            $from = $order->status;

            if (! $from->canMoveTo($to) && ! $this->isRefusalClosure($from, $to, $reasonCode)) {
                throw InvalidOrderTransitionException::notAllowed($from->value, $to->value);
            }

            if ($to === OrderStatus::Cancelled) {
                $this->cancellation->assertAllowed($order, $actorId);
            }

            // The parcel is closed only when every live production job passed quality control (URT-16, production.md §3).
            if ($to === OrderStatus::Packed && $this->hasUnpassedJob($order->id)) {
                throw InvalidOrderTransitionException::productionNotPassed();
            }

            if ($to === OrderStatus::Packed) {
                if ($this->hasOpenStockLineShortage($order->id)) {
                    throw InvalidOrderTransitionException::materialNotArrived();
                }

                $this->cut->issueStockLines($order->id);
            }

            $changed = DB::table('orders')->where('id', $order->id)->where('status', $from->value)->where('version', $order->version)->update([
                'status' => $to->value,
                'version' => $order->version + 1,
                'updated_at' => $now,
            ] + $this->stamps($to, $now) + $extra);

            if ($changed !== 1) {
                throw InvalidOrderTransitionException::stale();
            }

            DB::table('order_status_history')->insert([
                'order_id' => $order->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'operation_key' => 'order:'.$order->id.':'.$from->value.'>'.$to->value,
                'reason_code' => $reasonCode,
                'actor_type' => $actorType,
                'actor_user_id' => $actorId,
                'note' => $note,
                'occurred_at' => $now,
            ]);

            if ($to === OrderStatus::Cancelled && $from === OrderStatus::PendingPayment) {
                $this->redemptions->forOrder($order->id, $now);
            }

            if ($to === OrderStatus::Cancelled) {
                if ($from === OrderStatus::Packed) {
                    $this->cut->returnStockLines($order->id);
                }

                // SPR-21: the same transaction leaves no held stock, no open workshop job and no payment still waiting for money.
                $this->stock->release($order->id);
                $this->production->cancelOpenFor($order->id, $actorId, $reasonCode);
                $this->offlinePayments->close($order->id, $now);
            }

            if ($to === OrderStatus::Placed) {
                // SPR-11: placing allocates the held stock, so no expiry run can free it any more.
                $this->stock->allocate($order->id, $now);

                if ($from === OrderStatus::PendingPayment) {
                    $this->promisedDate->onPaymentConfirmed($order);
                }

                $this->production->openFor($order);
                $this->outbox->publish('invoice.requested', 'invoice:order:'.$order->public_id, ['v' => 1, 'order_public_id' => $order->public_id]);
            }

            $this->outbox->publish('order.status_changed', 'order:'.$order->public_id, ['v' => 1, 'order_public_id' => $order->public_id, 'from' => $from->value, 'to' => $to->value], $order->version + 1);

            if ($actorType === OrderActor::Admin->value || $actorType === OrderActor::Customer->value) {
                $this->audit->record('orders', 'status_changed', 'Order status changed', ['order' => $order->public_id, 'from' => $from->value, 'to' => $to->value, 'reason' => $reasonCode, 'actor_type' => $actorType], $order, $actorId === null ? null : User::query()->find($actorId));
            }

            return Order::query()->findOrFail($order->id);
        });
    }

    private function hasUnpassedJob(int $orderId): bool
    {
        return DB::table('production_jobs')->where('order_id', $orderId)->whereNotIn('status', [ProductionJobStatus::QcPassed->value, ProductionJobStatus::Cancelled->value])->exists();
    }

    private function hasOpenStockLineShortage(int $orderId): bool
    {
        return DB::table('material_shortages as s')->join('order_items as i', 'i.id', '=', 's.order_item_id')->where('i.order_id', $orderId)->where('i.item_kind', '<>', ProductType::MadeToMeasure->value)->where('s.status', 'open')->exists();
    }

    /**
     * A manual step is also held against the role of the person taking it, so no screen or forged call widens it.
     */
    private function assertRoleMayMove(OrderStatus $from, OrderStatus $to, string $actorType, ?int $actorId): void
    {
        $actor = $actorType === 'admin' && $actorId !== null ? User::query()->find($actorId) : null;

        if ($actor instanceof User && ! OrderTransitionAuthority::allows($actor, $from, $to)) {
            throw InvalidOrderTransitionException::roleNotAllowed($from->value, $to->value);
        }
    }

    private function isRefusalClosure(OrderStatus $from, OrderStatus $to, string $reasonCode): bool
    {
        return $from === OrderStatus::Shipped && $to === OrderStatus::Cancelled && $reasonCode === self::REASON_COD_REFUSED;
    }

    /**
     * @return array<string, CarbonInterface>
     */
    private function stamps(OrderStatus $to, CarbonInterface $now): array
    {
        return match ($to) {
            OrderStatus::Placed => ['placed_at' => $now],
            OrderStatus::Cancelled => ['cancelled_at' => $now],
            OrderStatus::Completed => ['completed_at' => $now],
            default => [],
        };
    }
}
