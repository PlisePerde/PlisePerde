<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\PaymentProvider;
use App\Exceptions\Returns\ReturnRequestException;
use Illuminate\Support\Facades\DB;

/**
 * Pays an inspected return back to the card that paid the order, from the panel (IAD-24, Blueprint admin-return-request refundCard).
 * The return moves to refunded only when the provider confirmed; the capture limit in RefundService is the final guard (SPY-10).
 */
final readonly class ReturnCardRefund
{
    public function __construct(private ReturnRefunds $refunds, private ReturnCardProvider $providers, private ReturnShipmentProof $proof) {}

    public function isOpen(string $returnPublicId): bool
    {
        return $this->mayRefund($returnPublicId) && $this->providers->for($returnPublicId) instanceof PaymentProvider;
    }

    /**
     * A return is paid back from `inspected` or, for a withdrawal with proof of shipment, while the parcel travels; again from `refund_pending` only when every earlier attempt was declined: a refund that is
     * still open or already confirmed must never be followed by a second one (double click, stale screen).
     */
    private function mayRefund(string $returnPublicId): bool
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->first();

        if ($return === null) {
            return false;
        }

        if ($return->status === 'inspected' || $this->proof->opensRefund($return)) {
            return true;
        }

        return $return->status === 'refund_pending' && $this->allAttemptsFailed($returnPublicId);
    }

    /**
     * True when no refund of this return moved or may still move money: every attempt was definitely refused (IAD-35, IAD-38).
     */
    public function allAttemptsFailed(string $returnPublicId): bool
    {
        return ! DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')->join('returns as t', 't.id', '=', 'r.return_id')
            ->where('t.public_id', $returnPublicId)->where('o.status', '!=', 'failed')->exists();
    }

    /**
     * @return string public id of the refund
     *
     * @throws ReturnRequestException
     */
    public function handle(string $returnPublicId, ?int $actorId): string
    {
        if (! $this->mayRefund($returnPublicId)) {
            throw ReturnRequestException::notAllowed((string) DB::table('returns')->where('public_id', $returnPublicId)->value('status'), 'refunded');
        }

        $provider = $this->providers->for($returnPublicId);

        if (! $provider instanceof PaymentProvider) {
            throw ReturnRequestException::cardProviderUnavailable();
        }

        return $this->refunds->refundToCard($returnPublicId, $provider, $actorId);
    }
}
