<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Payments\CashCollection;
use App\Data\Payments\PaymentFinding;
use App\Enums\OrderStatus;
use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Notifications\PaymentNotices;
use App\Services\Orders\OrderStatusTransitionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Cash on delivery (ODM-38, Q-23): the order is recorded as `pending_payment` with a payment attempt, so it shows in the panel and
 * holds its stock for `payments.cash_on_delivery_confirmation_hours`. An operator confirms it (`cod_confirmed`), which places it;
 * the money is written as a manual capture only when the carrier's collection report or the operator records it.
 */
final readonly class CashOnDeliveryPayments
{
    private const string PROVIDER = 'cash_on_delivery';

    private const string SCOPE = 'cash_on_delivery:manual';

    public function __construct(private OrderStatusTransitionService $transitions, private AuditLogger $audit, private PaymentFindings $findings, private ShopClock $clock, private PaymentNotices $notices) {}

    /**
     * Opens the payment record of a pending order; calling it again returns the same attempt.
     */
    public function start(Order $order): int
    {
        return DB::transaction(function () use ($order): int {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $existing = DB::table('payment_attempts')->where('order_id', $locked->id)->where('provider', self::PROVIDER)->value('id');

            if ($existing !== null) {
                return (int) $existing;
            }

            if ($locked->status !== OrderStatus::PendingPayment) {
                throw PaymentNotAllowedException::orderNotPayable();
            }

            $now = now();

            $attemptId = (int) DB::table('payment_attempts')->insertGetId([
                'order_id' => $locked->id,
                'attempt_no' => 1,
                'provider' => self::PROVIDER,
                'provider_scope' => self::SCOPE,
                'provider_conversation_key' => 'order-'.$locked->id.'-cod',
                'status' => 'pending',
                'amount_minor' => $locked->total_minor,
                'currency_code' => $locked->currency_code,
                'expires_at' => $locked->payment_due_at,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // The customer is told the process at once: confirmation first, payment at the door (N-8).
            $this->notices->publish(PaymentNotices::COD_RECEIVED, $locked);

            return $attemptId;
        });
    }

    /**
     * The operator confirms the order: it is placed and its stock reservation becomes allocated.
     */
    public function confirm(Order $order, int $actorId, string $note): Order
    {
        return DB::transaction(function () use ($order, $actorId, $note): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->assertCashOnDelivery($locked);

            if ($locked->status !== OrderStatus::PendingPayment) {
                throw $locked->status === OrderStatus::Cancelled ? PaymentNotAllowedException::orderNotPayable() : PaymentNotAllowedException::alreadyConfirmed();
            }

            return $this->transitions->transition($locked, OrderStatus::Placed, 'cod_confirmed', 'admin', $actorId, $note);
        });
    }

    /**
     * Writes the money the carrier paid over as a manual capture. Without details the whole open balance was collected today.
     * A different amount needs a note: it is recorded as it is, a finding is opened for follow-up, and a short order stays in
     * the "waiting for collection" queue until the rest is recorded (ODM-38a).
     *
     * @return bool false when nothing was open any more
     *
     * @throws PaymentNotAllowedException
     */
    public function recordCollection(Order $order, int $actorId, CashCollection $collection = new CashCollection): bool
    {
        return DB::transaction(function () use ($order, $actorId, $collection): bool {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->assertCashOnDelivery($locked);

            if (in_array($locked->status, [OrderStatus::PendingPayment, OrderStatus::Cancelled], true)) {
                throw PaymentNotAllowedException::orderNotPayable();
            }

            $attemptId = $this->start($locked);

            if (DB::table('payment_attempts')->where('id', $attemptId)->value('status') === 'succeeded') {
                return false;
            }

            $earlier = DB::table('payment_operations')->where('payment_attempt_id', $attemptId)->where('kind', 'capture')->where('status', 'succeeded');
            $collected = (int) (clone $earlier)->sum('amount_minor');
            $open = $locked->total_minor - $collected;
            $amount = $collection->amountMinor ?? $open;

            if ($amount <= 0 || ($amount !== $open && trim((string) $collection->note) === '')) {
                throw PaymentNotAllowedException::collectionAmountInvalid();
            }

            $part = $earlier->count() + 1;
            $suffix = $part === 1 ? '' : ':'.$part;
            $now = now();
            $operationId = DB::table('payment_operations')->insertGetId([
                'payment_attempt_id' => $attemptId,
                'kind' => 'capture',
                'operation_key' => 'capture:cod:'.$locked->id.$suffix,
                'amount_minor' => $amount,
                'status' => 'succeeded',
                'attempt_count' => 1,
                'created_at' => $now,
                'resolved_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('payment_provider_effects')->insert([
                'payment_operation_id' => $operationId,
                'provider' => self::PROVIDER,
                'provider_scope' => self::SCOPE,
                'effect_kind' => 'manual_capture',
                'provider_effect_key' => 'cash_on_delivery:'.$locked->id.':collection'.$suffix,
                'external_reference' => $collection->reference === null || trim($collection->reference) === '' ? null : trim($collection->reference),
                'amount_minor' => $amount,
                'observed_via' => 'admin',
                'observed_at' => $this->moment($collection->receivedOn),
            ]);
            // A short collection leaves the attempt open, so the order is still waited for.
            DB::table('payment_attempts')->where('id', $attemptId)->update(['status' => $amount >= $open ? 'succeeded' : 'pending', 'updated_at' => $now]);
            $this->audit->record('payment', 'cod_collection_recorded', 'Cash on delivery collection recorded', ['order' => $locked->public_id, 'amount_minor' => $amount, 'open_minor' => $open, 'note' => $collection->note], $locked, User::query()->find($actorId));

            if ($amount !== $open) {
                $this->findings->report(new PaymentFinding(
                    PaymentFinding::COD_DIFFERENCE,
                    'order:'.$locked->id,
                    $amount < $open ? PaymentFinding::detail('cod_short') : PaymentFinding::detail('cod_over'),
                    $open,
                    $amount,
                ));
            }

            return true;
        });
    }

    /**
     * What is still to be collected for an order.
     */
    public function openMinor(Order $order): int
    {
        $collected = (int) DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->where('a.order_id', $order->id)->where('a.provider', self::PROVIDER)->where('o.kind', 'capture')->where('o.status', 'succeeded')->sum('o.amount_minor');

        return max(0, $order->total_minor - $collected);
    }

    /**
     * The moment the money moved: now for today, otherwise noon of that shop day, so no time zone shifts the date.
     */
    private function moment(?string $receivedOn): CarbonImmutable
    {
        if ($receivedOn === null || $receivedOn === $this->clock->today()) {
            return CarbonImmutable::now();
        }

        return CarbonImmutable::parse($receivedOn.' 12:00:00', $this->clock->now()->timezone)->utc();
    }

    private function assertCashOnDelivery(Order $order): void
    {
        if ($order->payment_method->value !== self::PROVIDER) {
            throw PaymentNotAllowedException::notCashOnDelivery();
        }
    }
}
