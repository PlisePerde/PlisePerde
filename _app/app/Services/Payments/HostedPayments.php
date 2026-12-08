<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\HostedCheckoutRequest;
use App\Data\Payments\HostedSession;
use App\Data\Payments\PaymentFinding;
use App\Data\Payments\ProviderCharge;
use App\Enums\OrderStatus;
use App\Enums\PaymentOutcome;
use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Order;
use App\Services\Database\RetriedTransaction;
use App\Services\Notifications\PaymentNotices;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Card payment on a provider-hosted form (PayTR iFrame, iyzico checkout form). Starting one opens an attempt "requires_action";
 * only a verified provider notification closes it, and it closes through OrderPayments::settleWith like every other payment
 * (amount and currency must match the order, a late capture is never silently accepted). The notification is idempotent:
 * the first result wins, repeats change nothing (PayTR retries until it hears "OK").
 */
final readonly class HostedPayments
{
    public const int SESSION_MINUTES = 30;

    /** The attempt was closed because its form could not be shown again (the cached session was gone). */
    public const string SESSION_LOST = 'session_lost';

    /** Closed attempts a late, verified notification may still settle: the money may really have been taken (RD-S3-011). */
    private const array LATE_SETTLEABLE_FAILURES = [self::SESSION_LOST, UnknownPaymentReconciler::NOT_FOUND_AT_PROVIDER];

    public function __construct(private OrderPayments $payments, private PaymentFindings $findings) {}

    /**
     * Opens (or re-shows) the hosted form of an order that is waiting for its payment.
     *
     * @throws PaymentNotAllowedException the order is not payable now
     */
    public function begin(Order $order, HostedCheckoutProvider $provider, HostedCheckoutRequest $request): HostedSession
    {
        $attempt = $this->openAttempt($order, $provider);

        if ($attempt['existing'] !== null) {
            $cached = Cache::get($this->cacheKey($attempt['existing']));
            $session = is_array($cached) ? HostedSession::fromArray($cached) : null;

            if ($session instanceof HostedSession) {
                return $session;
            }

            // The form cannot be shown again (cache cleared): close that attempt and open a fresh one instead of locking the customer out for 30 minutes.
            // A payment the old form may still bring is settled later through its own conversation key.
            $this->abandon($attempt['existing']);
            $attempt = $this->openAttempt($order, $provider);
        }

        try {
            $session = $provider->createSession(new HostedCheckoutRequest(...[...get_object_vars($request), 'conversationKey' => $attempt['conversation_key']]));
        } catch (\Throwable $exception) {
            $this->fail($attempt['attempt_id'], $attempt['operation_id'], 'session_refused');

            throw $exception;
        }

        Cache::put($this->cacheKey($attempt['attempt_id']), $session->toArray(), now()->addMinutes(self::SESSION_MINUTES));

        return $session;
    }

    /**
     * Applies a verified notification or status lookup. Returns null when no waiting attempt belongs to it (unknown or already
     * handled). A result of another account or mode is not this attempt's money and goes to the operator (ODM-14); a result in
     * another currency parks the attempt as unknown for the operator.
     */
    public function complete(CallbackOutcome $outcome, string $observedVia = 'webhook'): ?PaymentOutcome
    {
        // The attempt row is locked while it is settled: a second, simultaneous notification waits and then finds it closed.
        return app(RetriedTransaction::class)->run(function () use ($outcome, $observedVia): ?PaymentOutcome {
            $attempt = DB::table('payment_attempts')->where('provider', $outcome->provider)->where('provider_conversation_key', $outcome->conversationKey)->lockForUpdate()->first();

            if ($attempt === null || ! $this->canSettle($attempt, $outcome)) {
                return null;
            }

            if ($outcome->providerScope !== null && $outcome->providerScope !== $attempt->provider_scope) {
                $this->findings->report(new PaymentFinding(PaymentFinding::CALLBACK_MISMATCH, 'attempt:'.$attempt->id, PaymentFinding::detail('callback_scope', ['received' => $outcome->providerScope, 'expected' => $attempt->provider_scope])));

                return null;
            }

            $order = Order::query()->findOrFail((int) $attempt->order_id);
            $currencyMatches = $outcome->currencyCode === null || $outcome->currencyCode === $attempt->currency_code;
            $operationId = (int) DB::table('payment_operations')->where('payment_attempt_id', $attempt->id)->where('kind', 'capture')->value('id');
            // Money was taken but the amount is not the order total: never call that a decline; park it for reconciliation (SPY-05).
            $fee = $outcome->paid ? $this->installmentFee((int) $attempt->amount_minor, $outcome->amountMinor) : 0;
            $status = ! $outcome->paid ? 'failed' : ($currencyMatches && $outcome->amountMinor - $fee === $order->total_minor ? 'captured' : 'unknown');

            if ($outcome->paid && $status === 'unknown') {
                $this->findings->report(new PaymentFinding(PaymentFinding::CALLBACK_MISMATCH, 'attempt:'.$attempt->id, PaymentFinding::detail('callback_amount', ['received' => $outcome->currencyCode ?? $attempt->currency_code, 'expected' => $attempt->currency_code]), $order->total_minor, $outcome->amountMinor));
            }

            // The charge carries what the order is owed; the instalment fee rides beside it (total_amount != payment_amount).
            $charge = new ProviderCharge($outcome->providerPaymentId ?? $outcome->conversationKey, $status, $outcome->amountMinor - $fee, $order->currency_code, $outcome->paid ? null : ($outcome->reason ?? 'declined'));

            $result = $this->payments->settleWith($order, (int) $attempt->id, $operationId, $outcome->provider, (string) $attempt->provider_scope, $charge, $observedVia, null, $fee);

            // The customer may have left the payment form: a refused card is told by e-mail, the same notice the reconciliation sends (S-VC-6).
            if ($result === PaymentOutcome::Declined) {
                app(PaymentNotices::class)->publish(PaymentNotices::PAYMENT_FAILED, $order);
            }

            return $result;
        });
    }

    /**
     * A waiting attempt takes any result; an attempt closed only because we lost track of it takes a late capture (never a late decline).
     */
    private function canSettle(\stdClass $attempt, CallbackOutcome $outcome): bool
    {
        if (in_array($attempt->status, ['requires_action', 'processing', 'unknown'], true)) {
            return true;
        }

        return $outcome->paid && $attempt->status === 'failed' && in_array($attempt->failure_code, self::LATE_SETTLEABLE_FAILURES, true);
    }

    /**
     * The order a verified callback belongs to, found through its provider and conversation key.
     */
    public function orderOf(CallbackOutcome $outcome): ?Order
    {
        $orderId = DB::table('payment_attempts')->where('provider', $outcome->provider)->where('provider_conversation_key', $outcome->conversationKey)->value('order_id');

        return $orderId === null ? null : Order::query()->find((int) $orderId);
    }

    /**
     * The instalment fee inside a signed `total_amount` (PayTR: total_amount = payment_amount + fee). Our own attempt amount is the
     * trusted payment_amount, because the echoed payment_amount is not covered by the notification's hash. Zero unless Q-64 has
     * opened instalments (config) and the surplus is a plausible fee.
     */
    private function installmentFee(int $attemptAmountMinor, int $collectedMinor): int
    {
        $surplus = $collectedMinor - $attemptAmountMinor;

        if (! config()->boolean('payment_installments.accept_hosted_surcharge') || $surplus <= 0) {
            return 0;
        }

        return $surplus * 10000 <= $attemptAmountMinor * config()->integer('payment_installments.max_surcharge_basis_points') ? $surplus : 0;
    }

    /**
     * The provider-facing key of an order's attempt: letters and digits only, because PayTR accepts nothing else (merchant_oid).
     */
    public static function conversationKey(Order $order, int $attemptNo): string
    {
        return $order->public_id.'A'.$attemptNo;
    }

    /**
     * @return array{attempt_id: int, operation_id: int, conversation_key: string, existing: int|null}
     */
    private function openAttempt(Order $order, HostedCheckoutProvider $provider): array
    {
        return DB::transaction(function () use ($order, $provider): array {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== OrderStatus::PendingPayment || ! $locked->payment_method->isCard()) {
                throw PaymentNotAllowedException::orderNotPayable();
            }

            $open = DB::table('payment_attempts')->where('order_id', $locked->id)->where('provider', $provider->code())->where('status', 'requires_action')->where('expires_at', '>', now())->orderByDesc('id')->first();

            if ($open !== null) {
                return ['attempt_id' => (int) $open->id, 'operation_id' => 0, 'conversation_key' => (string) $open->provider_conversation_key, 'existing' => (int) $open->id];
            }

            if (DB::table('payment_attempts')->where('order_id', $locked->id)->whereIn('status', ['unknown', 'processing', 'requires_action'])->exists()) {
                throw PaymentNotAllowedException::unresolvedAttempt();
            }

            $number = (int) DB::table('payment_attempts')->where('order_id', $locked->id)->max('attempt_no') + 1;
            $key = self::conversationKey($locked, $number);
            $now = now();
            $attemptId = DB::table('payment_attempts')->insertGetId([
                'order_id' => $locked->id, 'attempt_no' => $number, 'provider' => $provider->code(), 'provider_scope' => $provider->scope(),
                'provider_conversation_key' => $key, 'status' => 'requires_action', 'amount_minor' => $locked->total_minor, 'currency_code' => $locked->currency_code,
                'expires_at' => $now->copy()->addMinutes(self::SESSION_MINUTES), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $operationId = DB::table('payment_operations')->insertGetId([
                'payment_attempt_id' => $attemptId, 'kind' => 'capture', 'operation_key' => 'capture:'.$attemptId, 'idempotency_key' => 'hosted:'.$locked->id.':'.$number,
                'amount_minor' => $locked->total_minor, 'status' => 'processing', 'attempt_count' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);

            return ['attempt_id' => $attemptId, 'operation_id' => $operationId, 'conversation_key' => $key, 'existing' => null];
        });
    }

    private function abandon(int $attemptId): void
    {
        $now = now();
        DB::table('payment_attempts')->where('id', $attemptId)->where('status', 'requires_action')->update(['status' => 'failed', 'failure_code' => self::SESSION_LOST, 'updated_at' => $now]);
        DB::table('payment_operations')->where('payment_attempt_id', $attemptId)->where('kind', 'capture')->where('status', 'processing')->update(['status' => 'failed', 'last_error_code' => self::SESSION_LOST, 'resolved_at' => $now, 'updated_at' => $now]);
    }

    private function fail(int $attemptId, int $operationId, string $code): void
    {
        // The provider's raw reason goes to the log and the attempt record, never to the customer (ERR-15).
        Log::notice('Card payment attempt failed.', ['payment_attempt_id' => $attemptId, 'failure_code' => $code]);

        $now = now();
        DB::table('payment_attempts')->where('id', $attemptId)->where('status', 'requires_action')->update(['status' => 'failed', 'failure_code' => $code, 'updated_at' => $now]);
        DB::table('payment_operations')->where('id', $operationId)->where('status', 'processing')->update(['status' => 'failed', 'last_error_code' => $code, 'resolved_at' => $now, 'updated_at' => $now]);
    }

    private function cacheKey(int $attemptId): string
    {
        return 'hosted-session:'.$attemptId;
    }
}
