<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnFileKind;
use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Payments\ManualBankRefund;
use Illuminate\Support\Facades\DB;

/**
 * The staff's "refund made" step of a bank refund: the transfer receipt is uploaded with it (IAD-27). It also serves a card
 * order whose card refund goes back by bank transfer, with a written reason (IAD-35), and the unused credit of an exchange
 * of an order that was not paid by card (IAD-57). The bank's reference of the transfer is recorded with it (ODM-46).
 */
final readonly class ReturnManualRefund
{
    public function __construct(private ReturnRefunds $refunds, private ReturnFiles $files, private ManualBankRefund $bank, private IbanValidator $ibans, private AuditLogger $audit, private ReturnCardRefund $card, private ReturnShipmentProof $proof) {}

    /**
     * Open from `inspected`, or from `refund_pending` when every card attempt failed (IAD-35).
     */
    public function isOpen(string $returnPublicId): bool
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->first();

        return $return !== null && ($return->status === ReturnStatus::Inspected->value || $this->proof->opensRefund($return)
            || ($return->status === ReturnStatus::RefundPending->value && $this->card->allAttemptsFailed($returnPublicId)));
    }

    /**
     * IAD-35: paying a card order out by bank transfer is explained, whether or not a card refund was tried and refused.
     */
    public function needsReason(string $returnPublicId): bool
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->first(['status', 'order_id']);

        return $return !== null && ($this->cardRefundFailed((string) $return->status) || $this->bank->hasCardCapture((int) $return->order_id));
    }

    private function cardRefundFailed(string $status): bool
    {
        return $status === ReturnStatus::RefundPending->value;
    }

    /**
     * @param  list<string>  $proofPaths  temporary paths of the bank receipt
     */
    public function record(string $returnPublicId, string $iban, string $payeeName, array $proofPaths, ?int $actorId, ?string $reason = null, ?string $bankReference = null, ?string $payeeOverrideReason = null): string
    {
        if (! $this->isOpen($returnPublicId)) {
            throw ReturnRequestException::notAllowed((string) DB::table('returns')->where('public_id', $returnPublicId)->value('status'), 'refunded');
        }

        $afterCardFailure = $this->cardRefundFailed((string) DB::table('returns')->where('public_id', $returnPublicId)->value('status'));
        $needsReason = $this->needsReason($returnPublicId);

        if ($needsReason && trim((string) $reason) === '') {
            throw ReturnRequestException::noteRequired();
        }

        $this->assertProofAndAccount($proofPaths, $iban, $payeeName);
        $this->files->attach($returnPublicId, ReturnFileKind::RefundProof, $proofPaths, $actorId);
        $refundId = $this->refunds->recordManualRefund($returnPublicId, $iban, $payeeName, $actorId, $bankReference, $needsReason ? trim((string) $reason) : null, $payeeOverrideReason);
        $this->forgetCustomerAccount($returnPublicId);

        if ($afterCardFailure) {
            $this->audit->record('payment', 'manual_refund_after_card_failure', 'Card refund failed; refunded by bank transfer', ['return' => $returnPublicId, 'refund' => $refundId, 'reason' => trim((string) $reason)]);
        }

        return $refundId;
    }

    /**
     * Pays the unused exchange credit of a non-card order back by bank transfer (IAD-57).
     *
     * @param  list<string>  $proofPaths
     */
    public function recordExchangeExcess(string $returnPublicId, string $iban, string $payeeName, array $proofPaths, ?int $actorId, ?string $bankReference = null, ?string $payeeOverrideReason = null): string
    {
        if ($this->refunds->pendingExchangeExcess($returnPublicId) === 0) {
            throw ReturnRequestException::noExcessToRefund();
        }

        $this->assertProofAndAccount($proofPaths, $iban, $payeeName);
        $this->files->attach($returnPublicId, ReturnFileKind::RefundProof, $proofPaths, $actorId);

        // The pending amount is read and paid under a lock on the return, so two staff pressing the button together pay it once.
        $refundId = DB::transaction(function () use ($returnPublicId, $iban, $payeeName, $actorId, $bankReference, $payeeOverrideReason): string {
            $return = DB::table('returns')->where('public_id', $returnPublicId)->lockForUpdate()->firstOrFail();
            $pending = $this->refunds->pendingExchangeExcess($returnPublicId);

            if ($pending === 0) {
                throw ReturnRequestException::noExcessToRefund();
            }

            return $this->bank->record(Order::query()->findOrFail((int) $return->order_id), $pending, 'return', $this->ibans->normalize($iban), trim($payeeName), $actorId, (int) $return->id, $this->refunds->shareOver($returnPublicId, $pending), bankReference: $bankReference, payeeOverrideReason: $payeeOverrideReason);
        });
        $this->forgetCustomerAccount($returnPublicId);

        return $refundId;
    }

    /**
     * @param  list<string>  $proofPaths
     */
    private function assertProofAndAccount(array $proofPaths, string $iban, string $payeeName): void
    {
        if ($proofPaths === []) {
            throw ReturnRequestException::proofRequired();
        }

        if (! $this->ibans->isValid($iban) || trim($payeeName) === '') {
            throw ReturnRequestException::invalidRefundAccount();
        }
    }

    /**
     * Once the money is sent the refund record holds the account; the copy the customer typed is deleted (data minimisation).
     */
    private function forgetCustomerAccount(string $returnPublicId): void
    {
        DB::table('returns')->where('public_id', $returnPublicId)->update(['refund_account_iban' => null, 'updated_at' => now()]);
    }
}
