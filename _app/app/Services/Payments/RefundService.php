<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Data\Returns\ShippingRefund;
use App\Enums\RefundReason;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Card refunds through the provider API. The limit check runs under lock before the provider call, counting pending and
 * unknown refunds too, so total refunds never exceed the money actually captured (SPY-10). The provider is called outside
 * transactions; its answer is recorded by RefundSettlement.
 */
final readonly class RefundService
{
    /** Operation states of a refund that moved the money or may still move it; only a refused one gives its amount back. */
    public const array COMMITTED_STATUSES = ['pending', 'processing', 'succeeded', 'unknown'];

    private const string COMPENSATION_KEY_PREFIX = 'compensation:';

    public function __construct(private RefundSettlement $settlement, private AuditLogger $audit, private CapturedPayments $captured, private RefundLines $lines) {}

    /**
     * @param  array<int, int>  $itemAmounts  order_item_id => refunded amount (tax included), may be empty for an order-level refund
     * @param  array<int, int>  $quantities  order_item_id => returned pieces
     * @param  string|null  $operationKey  a key derived from what is being refunded; asking again with the same key never opens a second refund
     * @return string public id of the refund
     */
    public function refund(Order $order, PaymentProvider $provider, int $amountMinor, string $reasonCode, array $itemAmounts = [], ?int $actorId = null, ?int $returnId = null, array $quantities = [], ?ShippingRefund $shipping = null, ?string $operationKey = null): string
    {
        $prepared = $this->prepare($order, null, $operationKey ?? 'refund:'.Str::ulid(), $amountMinor, $reasonCode, $itemAmounts, $actorId, $returnId, $quantities, $shipping);

        if ($prepared === null) {
            throw $operationKey === null ? RefundNotAllowedException::noCapture() : RefundNotAllowedException::alreadyRequested();
        }

        $this->settlement->send($prepared['operation_id'], $prepared['provider_payment_id'], $amountMinor, $provider, 'sync_response');
        $this->audit->record('payment', 'card_refund_requested', 'Card refund requested', ['order' => $order->public_id, 'refund' => $prepared['public_id'], 'amount_minor' => $amountMinor, 'currency' => $order->currency_code, 'reason' => $reasonCode]);

        return $prepared['public_id'];
    }

    /**
     * Returns one capture that could not pay its order, in full, under a key derived from that capture: asking twice for the
     * same capture never opens a second refund (ODM-25, ODM-26).
     *
     * @return string|null public id of the new refund; null when this capture's compensation was already opened
     */
    public function compensate(Order $order, PaymentProvider $provider, int $captureOperationId, RefundReason $reason): ?string
    {
        $amountMinor = (int) DB::table('payment_provider_effects')->where('payment_operation_id', $captureOperationId)->where('effect_kind', 'capture')->value('amount_minor');
        $prepared = $this->prepare($order, $captureOperationId, self::compensationKey($captureOperationId), $amountMinor, $reason->value, [], null);

        if ($prepared === null) {
            return null;
        }

        $this->settlement->send($prepared['operation_id'], $prepared['provider_payment_id'], $amountMinor, $provider, 'sync_response');

        return $prepared['public_id'];
    }

    public static function compensationKey(int $captureOperationId): string
    {
        return self::COMPENSATION_KEY_PREFIX.$captureOperationId;
    }

    /**
     * @param  array<int, int>  $itemAmounts
     * @param  array<int, int>  $quantities
     * @return array{operation_id: int, provider_payment_id: string, public_id: string}|null null when the operation key already exists
     */
    private function prepare(Order $order, ?int $captureOperationId, string $operationKey, int $amountMinor, string $reasonCode, array $itemAmounts, ?int $actorId, ?int $returnId = null, array $quantities = [], ?ShippingRefund $shipping = null): ?array
    {
        return DB::transaction(function () use ($order, $captureOperationId, $operationKey, $amountMinor, $reasonCode, $itemAmounts, $actorId, $returnId, $quantities, $shipping): ?array {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (DB::table('payment_operations')->where('operation_key', $operationKey)->exists()) {
                return null;
            }

            $captures = $this->captured->forOrder($locked->id)
                ->filter(static fn (\stdClass $capture): bool => $capture->effect_kind === 'capture' && $capture->provider_payment_id !== null)
                ->when($captureOperationId !== null, static fn ($rows) => $rows->where('id', $captureOperationId));

            if ($captures->isEmpty()) {
                throw RefundNotAllowedException::noCapture();
            }

            // Every collection has its own ceiling: the refund goes to the first provider capture that still has room for it (SPY-10).
            $capture = $amountMinor <= 0 ? null : $captures->first(static fn (\stdClass $candidate): bool => $amountMinor <= $candidate->available_minor);

            if ($capture === null) {
                throw RefundNotAllowedException::exceedsCapture();
            }

            $now = now();
            $operationId = DB::table('payment_operations')->insertGetId([
                'payment_attempt_id' => $capture->payment_attempt_id,
                'kind' => 'refund',
                'operation_key' => $operationKey,
                'amount_minor' => $amountMinor,
                'status' => 'processing',
                'attempt_count' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            // The provider's repeat key is committed with the intent, before any call (SPY-03).
            DB::table('payment_operations')->where('id', $operationId)->update(['idempotency_key' => RefundSettlement::idempotencyKey($operationId)]);
            $publicId = Str::upper((string) Str::ulid());
            $refundId = DB::table('refunds')->insertGetId([
                'public_id' => $publicId,
                'order_id' => $locked->id,
                'return_id' => $returnId,
                'capture_operation_id' => $capture->id,
                'refund_operation_id' => $operationId,
                'currency_code' => $locked->currency_code,
                'amount_minor' => $amountMinor,
                'shipping_refund_minor' => $shipping->grossMinor ?? 0,
                'shipping_tax_refund_minor' => $shipping->taxMinor ?? 0,
                'reason_code' => $reasonCode,
                'method' => 'provider_api',
                'created_by_user_id' => $actorId,
                'created_at' => $now,
            ]);

            $this->lines->write($refundId, $locked->id, $itemAmounts, $reasonCode, $quantities);

            return ['operation_id' => $operationId, 'provider_payment_id' => (string) $capture->provider_payment_id, 'public_id' => $publicId];
        });
    }
}
