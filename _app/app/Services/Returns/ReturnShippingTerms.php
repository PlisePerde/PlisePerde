<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Who pays the return carriage and whether the outbound delivery cost is paid back, decided per request with a written reason
 * (IAD-40, IAD-46, IAD-47). The legal default stands until staff change it; nothing changes once the money is sent.
 */
final readonly class ReturnShippingTerms
{
    public const array PAYERS = ['seller', 'customer'];

    public function __construct(private AuditLogger $audit) {}

    public function isOpen(string $status): bool
    {
        return ! in_array(ReturnStatus::tryFrom($status), [ReturnStatus::RefundPending, ReturnStatus::Refunded, ReturnStatus::Exchanged, ReturnStatus::Rejected, ReturnStatus::CancelledByCustomer, ReturnStatus::Closed, null], true);
    }

    public function set(string $returnPublicId, string $payer, bool $refundOutbound, string $note, User $actor): void
    {
        if (! in_array($payer, self::PAYERS, true) || trim($note) === '') {
            throw ReturnRequestException::noteRequired();
        }

        DB::transaction(function () use ($returnPublicId, $payer, $refundOutbound, $note, $actor): void {
            $return = ReturnRequest::query()->where('public_id', $returnPublicId)->lockForUpdate()->firstOrFail();

            if (! $this->isOpen($return->status)) {
                throw ReturnRequestException::notAllowed($return->status, 'shipping_terms');
            }

            DB::table('returns')->where('id', $return->id)->update([
                'return_shipping_payer' => $payer, 'return_shipping_payer_note' => trim($note),
                'refund_outbound_shipping' => $refundOutbound, 'refund_outbound_shipping_note' => trim($note), 'updated_at' => now(),
            ]);
            $this->audit->record('returns', 'shipping_terms_set', 'Return shipping terms decided', ['return' => $return->public_id, 'payer' => $payer, 'refund_outbound' => $refundOutbound, 'note' => trim($note)], $return, $actor);
        });
    }
}
