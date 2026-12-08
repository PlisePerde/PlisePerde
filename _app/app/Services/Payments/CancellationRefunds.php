<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Enums\RefundReason;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Outbox\Outbox;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * The refund promised by a decision that already happened (an approved cancellation, SPR-21; a bank transfer that paid too much,
 * ODM-32): a `pending` refund operation per collection, written in the transaction of the decision. A card collection gets its
 * refund row at once, so its capacity is held, and the money goes out through the provider when somebody with the refund
 * permission sends it (ROL-07). A transfer or cash collection waits until that person pays it by bank and records the IBAN and
 * the bank reference (ODM-46). The provider is never called inside a transaction (SPY-03).
 */
final readonly class CancellationRefunds
{
    private const array OFFLINE_PROVIDERS = ['bank_transfer', 'cash_on_delivery'];

    public function __construct(
        private CapturedPayments $captured,
        private RefundLines $lines,
        private RefundSettlement $settlement,
        private PaymentProviders $providers,
        private Outbox $outbox,
        private AuditLogger $audit,
        private PayeeVerification $payees,
    ) {}

    /**
     * Must run inside the caller's transaction with the order row locked.
     *
     * @return list<int> operation ids of the opened intents
     *
     * @throws RefundNotAllowedException the amount is more than the money still collected
     */
    public function open(Order $order, int $amountMinor, RefundReason $reason, ?int $actorId): array
    {
        $captures = $this->captured->forOrder($order->id)->filter(static fn (stdClass $capture): bool => $capture->available_minor > 0);

        if ($amountMinor < 0 || $amountMinor > (int) $captures->sum('available_minor')) {
            throw RefundNotAllowedException::amountOutOfRange();
        }

        $left = $amountMinor;
        $operations = [];

        foreach ($captures as $capture) {
            $share = min($left, (int) $capture->available_minor);

            if ($share === 0) {
                continue;
            }

            $operations[] = $this->openOne($order, $capture, $share, $reason, $actorId);
            $left -= $share;
        }

        return $operations;
    }

    /**
     * Intents of the order still waiting to be paid.
     *
     * @return Collection<int, stdClass> id, amount_minor, provider, needs_bank_details, reason_code
     */
    public function pending(int $orderId): Collection
    {
        return DB::table('payment_operations as o')
            ->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->where('a.order_id', $orderId)->where('o.kind', 'refund')->where('o.status', 'pending')
            ->where('o.operation_key', 'like', CapturedPayments::INTENT_PREFIX.'%')
            ->orderBy('o.id')
            ->get(['o.id', 'o.amount_minor', 'o.operation_key', 'a.provider'])
            ->map(function (stdClass $intent): stdClass {
                $intent->needs_bank_details = $this->isOffline((string) $intent->provider);
                $intent->reason_code = $this->parse((string) $intent->operation_key)['reason']->value;

                return $intent;
            });
    }

    /**
     * Sends a card refund intent through its provider. The claim is a conditional update, so two clicks send one refund.
     *
     * @return string the operation status after the answer: succeeded, failed or unknown
     *
     * @throws RefundNotAllowedException the intent is not waiting, or it needs a bank transfer
     */
    public function send(int $operationId, User $actor): string
    {
        $intent = $this->intent($operationId);
        $provider = $this->providers->refunder((string) $intent->provider);

        if ($this->isOffline((string) $intent->provider) || ! $provider instanceof PaymentProvider || $intent->provider_payment_id === null) {
            throw RefundNotAllowedException::noCapture();
        }

        $claimed = DB::table('payment_operations')->where('id', $operationId)->where('status', 'pending')
            ->update(['status' => 'processing', 'attempt_count' => 1, 'updated_at' => now()]);

        if ($claimed !== 1) {
            throw RefundNotAllowedException::intentNotPending();
        }

        $status = $this->settlement->send($operationId, (string) $intent->provider_payment_id, (int) $intent->amount_minor, $provider, 'sync_response');
        $this->audit->record('payment', 'card_refund_sent', 'Card refund sent', ['order' => $intent->order_public_id, 'amount_minor' => (int) $intent->amount_minor, 'status' => $status], causer: $actor);

        return $status;
    }

    /**
     * Records the bank transfer the operator sent for an offline intent: the refund row with the encrypted IBAN, the bank
     * reference and the `manual_refund` effect (ODM-46).
     *
     * @return string public id of the refund
     *
     * @throws RefundNotAllowedException the intent is not waiting any more
     */
    public function completeManually(int $operationId, string $normalizedIban, string $payeeName, string $bankReference, User $actor, ?string $payeeOverrideReason = null): string
    {
        return DB::transaction(function () use ($operationId, $normalizedIban, $payeeName, $bankReference, $actor, $payeeOverrideReason): string {
            $intent = $this->intent($operationId);
            $order = Order::query()->lockForUpdate()->findOrFail((int) $intent->order_id);

            if (! $this->isOffline((string) $intent->provider)) {
                throw RefundNotAllowedException::intentNotPending();
            }

            $override = $this->payees->verify($order, $payeeName, $payeeOverrideReason, $actor->id);
            $now = now();
            $claimed = DB::table('payment_operations')->where('id', $operationId)->where('status', 'pending')
                ->update(['status' => 'succeeded', 'attempt_count' => 1, 'resolved_at' => $now, 'updated_at' => $now]);

            if ($claimed !== 1) {
                throw RefundNotAllowedException::intentNotPending();
            }

            ['reason' => $reason, 'capture' => $captureOperationId] = $this->parse((string) $intent->operation_key);
            $amount = (int) $intent->amount_minor;
            $publicId = (string) Str::ulid();
            $this->insertRefund($order, $publicId, $captureOperationId, $operationId, $amount, $reason, [
                'method' => 'manual_bank_transfer', 'payee_name' => $payeeName, 'payee_iban' => Crypt::encryptString($normalizedIban),
                'payee_iban_last4' => substr($normalizedIban, -4), 'bank_reference' => $bankReference, 'manual_completed_at' => $now, 'payee_override_reason' => $override,
            ], $actor->id);
            DB::table('payment_provider_effects')->insert([
                'payment_operation_id' => $operationId, 'provider' => $intent->provider, 'provider_scope' => $intent->provider_scope, 'effect_kind' => 'manual_refund',
                'provider_effect_key' => 'manual_refund:'.$publicId, 'amount_minor' => $amount, 'observed_via' => 'admin', 'observed_at' => $now,
            ]);
            $this->audit->record('payment', 'manual_refund_recorded', 'Manual bank transfer refund recorded', ['order' => $order->public_id, 'refund' => $publicId, 'amount_minor' => $amount, 'currency' => $order->currency_code, 'reason' => $reason->value, 'payee_iban_last4' => substr($normalizedIban, -4), 'bank_reference' => $bankReference], $order, $actor);

            if (! $reason->isCompensation()) {
                $this->outbox->publish('invoice.credit_requested', 'invoice:refund:'.$publicId, ['v' => 1, 'refund_public_id' => $publicId]);
            }

            return $publicId;
        });
    }

    private function openOne(Order $order, stdClass $capture, int $amountMinor, RefundReason $reason, ?int $actorId): int
    {
        $now = now();
        $operationId = DB::table('payment_operations')->insertGetId([
            'payment_attempt_id' => $capture->payment_attempt_id, 'kind' => 'refund',
            'operation_key' => CapturedPayments::INTENT_PREFIX.$reason->value.':'.$capture->id.':'.Str::ulid(),
            'amount_minor' => $amountMinor, 'status' => 'pending', 'attempt_count' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);

        if (! $this->isOffline((string) $capture->provider)) {
            DB::table('payment_operations')->where('id', $operationId)->update(['idempotency_key' => RefundSettlement::idempotencyKey($operationId)]);
            $this->insertRefund($order, (string) Str::ulid(), (int) $capture->id, $operationId, $amountMinor, $reason, ['method' => 'provider_api'], $actorId);
        }

        return $operationId;
    }

    /**
     * @param  array<string, mixed>  $method  the columns of the refund method
     */
    private function insertRefund(Order $order, string $publicId, int $captureOperationId, int $operationId, int $amountMinor, RefundReason $reason, array $method, ?int $actorId): void
    {
        // An overpayment never was part of the sale, so it carries no line or shipping share.
        $allocation = $reason === RefundReason::Overpayment ? ['items' => [], 'shipping_minor' => 0, 'shipping_tax_minor' => 0] : $this->lines->allocate($order->id, $amountMinor);
        $refundId = DB::table('refunds')->insertGetId([
            'public_id' => $publicId, 'order_id' => $order->id, 'capture_operation_id' => $captureOperationId, 'refund_operation_id' => $operationId,
            'currency_code' => $order->currency_code, 'amount_minor' => $amountMinor, 'shipping_refund_minor' => $allocation['shipping_minor'],
            'shipping_tax_refund_minor' => $allocation['shipping_tax_minor'], 'reason_code' => $reason->value, 'created_by_user_id' => $actorId, 'created_at' => now(),
        ] + $method);
        $this->lines->write($refundId, $order->id, $allocation['items'], $reason->value);
    }

    private function intent(int $operationId): stdClass
    {
        $intent = DB::table('payment_operations as o')
            ->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->join('orders', 'orders.id', '=', 'a.order_id')
            ->where('o.id', $operationId)->where('o.kind', 'refund')->where('o.operation_key', 'like', CapturedPayments::INTENT_PREFIX.'%')
            ->first(['o.id', 'o.amount_minor', 'o.operation_key', 'a.order_id', 'a.provider', 'a.provider_scope', 'a.provider_payment_id', 'orders.public_id as order_public_id']);

        return $intent ?? throw RefundNotAllowedException::intentNotPending();
    }

    /**
     * @return array{reason: RefundReason, capture: int}
     */
    private function parse(string $operationKey): array
    {
        [$reason, $capture] = explode(':', substr($operationKey, strlen(CapturedPayments::INTENT_PREFIX)));

        return ['reason' => RefundReason::from($reason), 'capture' => (int) $capture];
    }

    private function isOffline(string $provider): bool
    {
        return in_array($provider, self::OFFLINE_PROVIDERS, true);
    }
}
