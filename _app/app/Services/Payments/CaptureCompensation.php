<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Enums\CaptureMismatch;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Review and compensation for a verified capture that could not pay its order: a late capture on a closed order, a second
 * capture on a paid one, or a capture of the wrong amount (ODM-25, ODM-26, ODM-14). The capture stays recorded, the order is
 * never touched, the money goes back in full under a key derived from the capture, and the operator is told once. Called
 * after the capture is committed, never inside a transaction (SPY-03).
 */
final readonly class CaptureCompensation
{
    private const string MANUAL = 'manual';

    private const string UNKNOWN = 'unknown';

    public function __construct(private RefundService $refunds, private LatePaymentAlert $alert) {}

    /**
     * @param  PaymentProvider|null  $provider  the API driver that took the money; null when it cannot refund through an API
     */
    public function open(Order $order, int $captureOperationId, CaptureMismatch $cause, ?PaymentProvider $provider): void
    {
        $refundId = null;
        $state = self::MANUAL;

        if ($provider instanceof PaymentProvider) {
            try {
                $refundId = $this->refunds->compensate($order, $provider, $captureOperationId, $cause->refundReason());

                if ($refundId === null) {
                    return;
                }

                $state = $this->stateOf($refundId);
            } catch (RefundNotAllowedException $exception) {
                report($exception);
            } catch (Throwable $exception) {
                report($exception);
                $refundId = $this->openRefundOf($captureOperationId);
                $state = $refundId === null ? self::MANUAL : self::UNKNOWN;
            }
        }

        $amountMinor = (int) DB::table('payment_provider_effects')->where('payment_operation_id', $captureOperationId)->whereIn('effect_kind', ['capture', 'manual_capture'])->value('amount_minor');
        $this->alert->send($order, $captureOperationId, $amountMinor, $cause, $state, $refundId);
    }

    private function stateOf(string $refundPublicId): string
    {
        $status = (string) DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')->where('r.public_id', $refundPublicId)->value('o.status');

        return in_array($status, ['succeeded', 'failed'], true) ? $status : self::UNKNOWN;
    }

    /**
     * The compensation refund that was committed before the provider call broke off; reconciliation resolves it.
     */
    private function openRefundOf(int $captureOperationId): ?string
    {
        $publicId = DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('o.operation_key', RefundService::compensationKey($captureOperationId))->value('r.public_id');

        return $publicId === null ? null : (string) $publicId;
    }
}
