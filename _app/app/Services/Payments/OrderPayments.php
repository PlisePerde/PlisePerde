<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Data\Payments\ProviderCharge;
use App\Enums\CaptureMismatch;
use App\Enums\OrderStatus;
use App\Enums\PaymentOutcome;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Order;
use App\Services\Database\RetriedTransaction;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Orders\OrderStockHold;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Card payment for one order. The order becomes `placed` only from a verified full capture, never from a return URL
 * alone (MSF-43). A capture that arrives too late, twice or for the wrong amount is kept and compensated (ODM-25). The provider
 * is called outside any transaction (SPY-03).
 */
final readonly class OrderPayments
{
    public function __construct(
        private OrderStatusTransitionService $transitions,
        private CaptureCompensation $compensation,
        private PaymentProviders $providers,
        private OrderStockHold $stock,
    ) {}

    public function pay(Order $order, PaymentProvider $provider): PaymentOutcome
    {
        $prepared = $this->prepare($order, $provider);
        $charge = $provider->startPayment($prepared['conversation_key'], $order->total_minor, $order->currency_code, $prepared['idempotency_key']);

        return $this->settle($order, $prepared['attempt_id'], $prepared['operation_id'], $provider, $charge, 'sync_response');
    }

    /**
     * @return array{attempt_id: int, operation_id: int, conversation_key: string, idempotency_key: string}
     */
    private function prepare(Order $order, PaymentProvider $provider): array
    {
        return DB::transaction(function () use ($order, $provider): array {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== OrderStatus::PendingPayment) {
                throw PaymentNotAllowedException::orderNotPayable();
            }

            if (DB::table('payment_attempts')->where('order_id', $locked->id)->whereIn('status', ['unknown', 'processing', 'requires_action'])->exists()) {
                throw PaymentNotAllowedException::unresolvedAttempt();
            }

            $number = (int) DB::table('payment_attempts')->where('order_id', $locked->id)->max('attempt_no') + 1;
            $conversation = 'order-'.$locked->id.'-attempt-'.$number;
            $idempotency = 'pay:'.$locked->id.':'.$number;
            $now = now();

            $attemptId = DB::table('payment_attempts')->insertGetId([
                'order_id' => $locked->id,
                'attempt_no' => $number,
                'provider' => $provider->code(),
                'provider_scope' => $provider->scope(),
                'provider_conversation_key' => $conversation,
                'status' => 'processing',
                'amount_minor' => $locked->total_minor,
                'currency_code' => $locked->currency_code,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $operationId = DB::table('payment_operations')->insertGetId([
                'payment_attempt_id' => $attemptId,
                'kind' => 'capture',
                'operation_key' => 'capture:'.$attemptId,
                'idempotency_key' => $idempotency,
                'amount_minor' => $locked->total_minor,
                'status' => 'processing',
                'attempt_count' => 1,
                'lease_token' => (string) Str::ulid(),
                'lease_expires_at' => $now->copy()->addSeconds(config()->integer('payments.operation_lease_seconds')),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return ['attempt_id' => $attemptId, 'operation_id' => $operationId, 'conversation_key' => $conversation, 'idempotency_key' => $idempotency];
        });
    }

    public function settle(Order $order, int $attemptId, int $operationId, PaymentProvider $provider, ProviderCharge $charge, string $observedVia): PaymentOutcome
    {
        return $this->settleWith($order, $attemptId, $operationId, $provider->code(), $provider->scope(), $charge, $observedVia, $provider);
    }

    /**
     * The one place a provider result becomes an order state: used for synchronous charges and hosted-form notifications alike.
     * A verified capture that cannot pay the order (late, second or wrong amount) is kept and compensated, never accepted.
     *
     * @param  PaymentProvider|null  $refunder  the API driver to return money through; looked up by code when not given
     */
    public function settleWith(Order $order, int $attemptId, int $operationId, string $providerCode, string $providerScope, ProviderCharge $charge, string $observedVia, ?PaymentProvider $refunder = null, int $installmentFeeMinor = 0): PaymentOutcome
    {
        if ($charge->status === 'unknown') {
            $this->mark($attemptId, $operationId, 'unknown', 'unknown');

            return PaymentOutcome::Unknown;
        }

        if (! $charge->isCaptured()) {
            $this->mark($attemptId, $operationId, 'failed', 'failed', $charge->failureCode ?? 'declined');

            return PaymentOutcome::Declined;
        }

        $settled = app(RetriedTransaction::class)->run(fn (): array => $this->capture($order, $attemptId, $operationId, $providerCode, $providerScope, $charge, $observedVia, $installmentFeeMinor));

        if ($settled['mismatch'] !== null) {
            // The provider's refund call never runs inside a caller's transaction (SPY-03, RD-S3-002): it waits for the outermost commit.
            $mismatch = $settled['mismatch'];
            DB::afterCommit(fn () => $this->compensation->open($order, $operationId, $mismatch, $refunder ?? $this->providers->refunder($providerCode)));
        }

        return $settled['outcome'];
    }

    /**
     * Records the verified capture, then places the order only when it is still waiting for exactly this amount and its stock is
     * still held: an order whose stock was already released is closed as expired and the money goes back (ODM-20, ODM-25).
     *
     * @return array{outcome: PaymentOutcome, mismatch: CaptureMismatch|null}
     */
    private function capture(Order $order, int $attemptId, int $operationId, string $providerCode, string $providerScope, ProviderCharge $charge, string $observedVia, int $installmentFeeMinor = 0): array
    {
        $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
        $now = now();

        // A result already recorded for this operation is the only one: a repeat changes nothing.
        if (DB::table('payment_operations')->where('id', $operationId)->value('status') === 'succeeded') {
            return ['outcome' => PaymentOutcome::Captured, 'mismatch' => null];
        }

        // Money taken in another currency than the order's is a wrong amount: it is kept on record and returned, never ignored.
        $wrongAmount = $charge->amountMinor !== $locked->total_minor || $charge->currencyCode !== $locked->currency_code;
        $mismatch = match (true) {
            $locked->status !== OrderStatus::PendingPayment => $this->otherCaptureExists($locked, $operationId) ? CaptureMismatch::AlreadyPaid : CaptureMismatch::OrderClosed,
            $wrongAmount => CaptureMismatch::AmountMismatch,
            default => null,
        };
        $attemptFailed = $mismatch === CaptureMismatch::AmountMismatch;
        $lapsed = $mismatch === null && $this->stock->wasReleased($locked->id);

        DB::table('payment_attempts')->where('id', $attemptId)->where('status', '<>', 'succeeded')->update([
            'status' => $attemptFailed ? 'failed' : 'succeeded',
            'failure_code' => $attemptFailed ? CaptureMismatch::AmountMismatch->value : null,
            'provider_payment_id' => $charge->providerPaymentId,
            'installment_fee_minor' => $installmentFeeMinor,
            'updated_at' => $now,
        ]);
        DB::table('payment_operations')->where('id', $operationId)->where('status', '<>', 'succeeded')->update(['status' => 'succeeded', 'resolved_at' => $now, 'last_error_code' => null, 'lease_token' => null, 'lease_expires_at' => null, 'updated_at' => $now]);
        DB::table('payment_provider_effects')->insert([
            'payment_operation_id' => $operationId,
            'provider' => $providerCode,
            'provider_scope' => $providerScope,
            'effect_kind' => 'capture',
            'provider_effect_key' => $charge->providerPaymentId,
            'amount_minor' => $charge->amountMinor + $installmentFeeMinor,
            'observed_via' => $observedVia,
            'observed_at' => $now,
        ]);

        if ($mismatch !== null) {
            return ['outcome' => $attemptFailed ? PaymentOutcome::Declined : PaymentOutcome::LateCapture, 'mismatch' => $mismatch];
        }

        if ($lapsed) {
            $this->transitions->transition($locked, OrderStatus::Cancelled, OrderStatusTransitionService::REASON_PAYMENT_EXPIRED, 'system');

            return ['outcome' => PaymentOutcome::LateCapture, 'mismatch' => CaptureMismatch::OrderClosed];
        }

        try {
            $this->transitions->transition($locked, OrderStatus::Placed, 'payment_captured', 'provider');
        } catch (InvalidOrderTransitionException) {
            return ['outcome' => PaymentOutcome::LateCapture, 'mismatch' => CaptureMismatch::OrderClosed];
        }

        return ['outcome' => PaymentOutcome::Captured, 'mismatch' => null];
    }

    private function otherCaptureExists(Order $order, int $operationId): bool
    {
        return DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->where('a.order_id', $order->id)->where('o.kind', 'capture')->where('o.status', 'succeeded')->where('o.id', '<>', $operationId)
            ->exists();
    }

    /**
     * Records a result without money: only an attempt and operation that still wait take it, so a late or out-of-order answer can
     * never turn a recorded capture back (ODM-16, DBC-27).
     */
    private function mark(int $attemptId, int $operationId, string $attemptStatus, string $operationStatus, ?string $errorCode = null): void
    {
        $now = now();
        if ($attemptStatus === 'failed') {
            // The provider's raw reason goes to the log and the attempt record, never to the customer (ERR-15).
            Log::notice('Payment attempt failed.', ['payment_attempt_id' => $attemptId, 'failure_code' => $errorCode]);
        }

        DB::table('payment_attempts')->where('id', $attemptId)->whereIn('status', ['pending', 'processing', 'requires_action', 'unknown'])->update(['status' => $attemptStatus, 'failure_code' => $errorCode, 'updated_at' => $now]);
        DB::table('payment_operations')->where('id', $operationId)->whereIn('status', ['pending', 'processing', 'unknown'])->update([
            'status' => $operationStatus,
            'last_error_code' => $errorCode,
            'resolved_at' => $operationStatus === 'failed' ? $now : null,
            'lease_token' => null,
            'lease_expires_at' => null,
            'updated_at' => $now,
        ]);
    }
}
