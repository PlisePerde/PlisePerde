<?php

declare(strict_types=1);

namespace App\Services\Payments;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The verified collections of an order and how much of each may still be refunded. Every collection has its own ceiling (SPY-10):
 * the captured effect less the refunds that moved money or may still move it, less chargebacks, less the refunds already promised but waiting for a
 * bank transfer (cancellation and overpayment intents).
 */
final class CapturedPayments
{
    public const string INTENT_PREFIX = 'refund:intent:';

    private const array CAPTURE_EFFECTS = ['capture', 'manual_capture'];

    /**
     * @return Collection<int, stdClass> id, payment_attempt_id, provider, provider_scope, provider_payment_id, amount_minor, effect_kind, available_minor
     */
    public function forOrder(int $orderId): Collection
    {
        return DB::table('payment_operations as o')
            ->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->join('payment_provider_effects as e', 'e.payment_operation_id', '=', 'o.id')
            ->where('a.order_id', $orderId)->where('o.kind', 'capture')->where('o.status', 'succeeded')->whereIn('e.effect_kind', self::CAPTURE_EFFECTS)
            ->orderBy('o.id')
            ->get(['o.id', 'o.payment_attempt_id', 'a.provider', 'a.provider_scope', 'a.provider_payment_id', 'e.amount_minor', 'e.effect_kind'])
            ->map(function (stdClass $capture): stdClass {
                $capture->available_minor = max(0, (int) $capture->amount_minor - $this->committed((int) $capture->id) - $this->promised((int) $capture->id) - $this->chargedBack((int) $capture->id));

                return $capture;
            });
    }

    public function availableForOrder(int $orderId): int
    {
        return (int) $this->forOrder($orderId)->sum('available_minor');
    }

    public function capturedForOrder(int $orderId): int
    {
        return (int) $this->forOrder($orderId)->sum('amount_minor');
    }

    /**
     * Refunds of one capture that moved the money or may still move it.
     */
    public function committed(int $captureOperationId): int
    {
        return (int) DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('r.capture_operation_id', $captureOperationId)->whereIn('o.status', RefundService::COMMITTED_STATUSES)->sum('r.amount_minor');
    }

    /**
     * Money the card network took back from one capture (DBS-04-0190); it is gone from the ceiling like a refund.
     */
    private function chargedBack(int $captureOperationId): int
    {
        return (int) DB::table('payment_operations as o')->join('payment_provider_effects as e', 'e.payment_operation_id', '=', 'o.id')
            ->where('o.kind', 'refund')->where('o.status', 'succeeded')->where('e.effect_kind', 'chargeback')
            ->where('o.operation_key', 'like', ChargebackRecorder::OPERATION_PREFIX.$captureOperationId.':%')->sum('e.amount_minor');
    }

    /**
     * Manual refund intents of one capture still waiting for their bank transfer; they have no refunds row yet.
     */
    private function promised(int $captureOperationId): int
    {
        return (int) DB::table('payment_operations as o')->leftJoin('refunds as r', 'r.refund_operation_id', '=', 'o.id')
            ->whereNull('r.id')->where('o.kind', 'refund')->where('o.status', 'pending')
            ->where('o.operation_key', 'like', self::INTENT_PREFIX.'%:'.$captureOperationId.':%')
            ->sum('o.amount_minor');
    }
}
