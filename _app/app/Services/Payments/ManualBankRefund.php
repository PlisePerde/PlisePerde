<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Returns\ShippingRefund;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Outbox\Outbox;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Records a refund the operator already sent by bank transfer: the operation, the refund row with the encrypted IBAN and the per-line amounts.
 * The total of all refunds of the capture never exceeds the capture (SPY-10). Used by returns and by the measurement adjustment.
 */
final readonly class ManualBankRefund
{
    private const array OFFLINE_PROVIDERS = ['bank_transfer', 'cash_on_delivery'];

    public function __construct(private Outbox $outbox, private AuditLogger $audit, private CapturedPayments $captured, private RefundLines $lines, private PayeeVerification $payees) {}

    /**
     * Must run inside the caller's transaction so the order lock covers the limit check.
     *
     * @param  array<int, int>  $itemAmounts  order_item_id => amount
     * @param  bool  $requestCredit  publish the credit-document request (false when the caller cuts its own)
     * @param  string|null  $bankReference  the bank's reference of the transfer the operator sent (ODM-46)
     * @param  string|null  $fallbackReason  why a card payment goes back by bank transfer; required for a card capture (IAD-35)
     * @param  array<int, int>  $quantities  order_item_id => returned pieces
     * @param  string|null  $payeeOverrideReason  why a holder who is not the buyer is paid; required for such a holder (IAD-30)
     * @return string public id of the refund
     *
     * @throws RefundNotAllowedException no capture, the refund would exceed it or a line, or the card fallback has no reason
     */
    public function record(Order $order, int $amountMinor, string $reasonCode, string $normalizedIban, string $payeeName, ?int $actorId, ?int $returnId = null, array $itemAmounts = [], bool $requestCredit = true, ?string $bankReference = null, ?string $fallbackReason = null, array $quantities = [], ?ShippingRefund $shipping = null, ?string $payeeOverrideReason = null): string
    {
        $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
        $captures = $this->captured->forOrder($locked->id);

        if ($captures->isEmpty()) {
            throw RefundNotAllowedException::noCapture();
        }

        // Every collection has its own ceiling (the order's payment and any measurement difference paid later); the refund
        // goes against the first one that still has room for it.
        $capture = $amountMinor <= 0 ? null : $captures->first(static fn (stdClass $candidate): bool => $amountMinor <= $candidate->available_minor);

        if ($capture === null) {
            throw RefundNotAllowedException::exceedsCapture();
        }

        $this->assertFallbackReason($capture, $fallbackReason);
        $override = $this->payees->verify($locked, $payeeName, $payeeOverrideReason, $actorId);

        $now = now();
        $operationId = DB::table('payment_operations')->insertGetId([
            'payment_attempt_id' => $capture->payment_attempt_id, 'kind' => 'refund', 'operation_key' => 'refund:manual:'.Str::ulid(),
            'amount_minor' => $amountMinor, 'status' => 'succeeded', 'attempt_count' => 1, 'created_at' => $now, 'resolved_at' => $now, 'updated_at' => $now,
        ]);
        $publicId = Str::upper((string) Str::ulid());
        $refundId = DB::table('refunds')->insertGetId([
            'public_id' => $publicId, 'order_id' => $locked->id, 'return_id' => $returnId, 'capture_operation_id' => $capture->id, 'refund_operation_id' => $operationId,
            'currency_code' => $locked->currency_code, 'amount_minor' => $amountMinor, 'shipping_refund_minor' => $shipping->grossMinor ?? 0, 'shipping_tax_refund_minor' => $shipping->taxMinor ?? 0, 'reason_code' => $reasonCode, 'method' => 'manual_bank_transfer',
            'payee_name' => $payeeName, 'payee_iban' => Crypt::encryptString($normalizedIban), 'payee_iban_last4' => substr($normalizedIban, -4),
            'bank_reference' => $bankReference, 'manual_fallback_reason' => $fallbackReason, 'payee_override_reason' => $override,
            'manual_completed_at' => $now, 'created_by_user_id' => $actorId, 'created_at' => $now,
        ]);
        $this->recordEffect($operationId, $capture, $publicId, $amountMinor);
        $this->lines->write($refundId, $locked->id, $itemAmounts, $reasonCode, $quantities);

        $this->audit->record('payment', 'manual_refund_recorded', 'Manual bank transfer refund recorded', ['order' => $locked->public_id, 'refund' => $publicId, 'amount_minor' => $amountMinor, 'currency' => $locked->currency_code, 'reason' => $reasonCode, 'payee_iban_last4' => substr($normalizedIban, -4), 'bank_reference' => $bankReference, 'card_fallback_reason' => $fallbackReason]);

        if ($requestCredit) {
            $this->outbox->publish('invoice.credit_requested', 'invoice:refund:'.$publicId, ['v' => 1, 'refund_public_id' => $publicId]);
        }

        return $publicId;
    }

    /**
     * Whether any collection of the order came through a card provider, so a bank-transfer refund needs its reason (IAD-35).
     */
    public function hasCardCapture(int $orderId): bool
    {
        return $this->captured->forOrder($orderId)->contains(static fn (stdClass $capture): bool => ! in_array($capture->provider, self::OFFLINE_PROVIDERS, true));
    }

    /**
     * IAD-35: a card payment goes back to the card; paying it out by bank transfer instead is a decision somebody explains.
     */
    private function assertFallbackReason(stdClass $capture, ?string $fallbackReason): void
    {
        if (! in_array($capture->provider, self::OFFLINE_PROVIDERS, true) && trim((string) $fallbackReason) === '') {
            throw RefundNotAllowedException::justificationRequired();
        }
    }

    /**
     * The money movement of a manual refund is its own provider effect (ODM-46), keyed by the refund it pays.
     */
    private function recordEffect(int $operationId, stdClass $capture, string $refundPublicId, int $amountMinor): void
    {
        DB::table('payment_provider_effects')->insert([
            'payment_operation_id' => $operationId, 'provider' => $capture->provider, 'provider_scope' => $capture->provider_scope, 'effect_kind' => 'manual_refund',
            'provider_effect_key' => 'manual_refund:'.$refundPublicId, 'amount_minor' => $amountMinor, 'observed_via' => 'admin', 'observed_at' => now(),
        ]);
    }
}
