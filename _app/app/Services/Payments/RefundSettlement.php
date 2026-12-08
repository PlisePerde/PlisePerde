<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Data\Payments\ProviderCharge;
use App\Enums\RefundReason;
use App\Services\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

/**
 * Turns a provider's refund answer into the refund operation's state: `refunded` = succeeded with its provider effect,
 * `unknown` = stays open for payments:reconcile-unknown, anything else = a definite failure. The provider is always asked
 * with the same idempotency key per operation, so a repeated question never refunds twice (SPY-03).
 */
final readonly class RefundSettlement
{
    private const string REFUNDED = 'refunded';

    private const string UNKNOWN = 'unknown';

    public function __construct(private Outbox $outbox, private OperationLease $leases) {}

    public static function idempotencyKey(int $operationId): string
    {
        return 'refund:'.$operationId;
    }

    /**
     * Asks the provider (outside any transaction) and records the answer.
     *
     * @return string the operation status after the answer: succeeded, failed or unknown
     */
    public function send(int $operationId, string $providerPaymentId, int $amountMinor, PaymentProvider $provider, string $observedVia): string
    {
        $lease = $this->leases->claim($operationId);

        if ($lease === null) {
            return (string) DB::table('payment_operations')->where('id', $operationId)->value('status');
        }

        try {
            $charge = $provider->refundPayment($providerPaymentId, $amountMinor, self::idempotencyKey($operationId));

            return $this->record($operationId, $amountMinor, $provider, $charge, $observedVia);
        } finally {
            $this->leases->release($operationId, $lease);
        }
    }

    private function record(int $operationId, int $amountMinor, PaymentProvider $provider, ProviderCharge $charge, string $observedVia): string
    {
        $status = match ($charge->status) {
            self::REFUNDED => 'succeeded',
            self::UNKNOWN => 'unknown',
            default => 'failed',
        };
        $now = now();

        DB::transaction(function () use ($operationId, $amountMinor, $provider, $charge, $observedVia, $status, $now): void {
            // Only an open operation takes an answer: a result that already arrived is never overwritten (DBC-27).
            $changed = DB::table('payment_operations')->where('id', $operationId)->whereIn('status', ['pending', 'processing', 'unknown'])->update([
                'status' => $status,
                'resolved_at' => $status === 'unknown' ? null : $now,
                'last_error_code' => $status === 'succeeded' ? null : ($charge->failureCode ?? $status),
                'updated_at' => $now,
            ]);

            if ($changed !== 1 || $status !== 'succeeded') {
                return;
            }

            DB::table('payment_provider_effects')->insert([
                'payment_operation_id' => $operationId,
                'provider' => $provider->code(),
                'provider_scope' => $provider->scope(),
                'effect_kind' => 'refund',
                'provider_effect_key' => $charge->providerPaymentId,
                'amount_minor' => $amountMinor,
                'observed_via' => $observedVia,
                'observed_at' => $now,
            ]);

            $refund = DB::table('refunds')->where('refund_operation_id', $operationId)->first(['public_id', 'reason_code']);

            $reason = $refund === null ? null : RefundReason::tryFrom((string) $refund->reason_code);

            if ($refund !== null && $reason?->isCompensation() !== true && $reason?->hasOwnCreditDocument() !== true) {
                $this->outbox->publish('invoice.credit_requested', 'invoice:refund:'.$refund->public_id, ['v' => 1, 'refund_public_id' => $refund->public_id]);
            }
        });

        return $status;
    }
}
