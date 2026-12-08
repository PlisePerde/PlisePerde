<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\AdminLinks;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffAlerts;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Proof that a withdrawn parcel is on its way. The seller may hold the refund of a withdrawal back only until the goods arrive or
 * the buyer proves they were sent, whichever comes first (distance sales contract 7.4, return policy §4 d): with the proof
 * recorded, the money step opens while the parcel is still travelling. The parcel is still received and inspected when it
 * arrives. Defect and wrong-item claims have no such right and wait for the inspection.
 */
final readonly class ReturnShipmentProof
{
    private const string STAFF_PERMISSION = 'process_refund';

    public function __construct(private AuditLogger $audit, private StaffAlerts $alerts, private AdminLinks $links) {}

    public function mayRecord(stdClass $return): bool
    {
        return $return->reason_code === ReturnReason::Withdrawal->value && $return->status === ReturnStatus::AwaitingShipment->value && $return->shipment_proof_at === null;
    }

    /**
     * Whether the refund of this request may be paid although the parcel has not arrived.
     */
    public function opensRefund(stdClass $return): bool
    {
        return $return->reason_code === ReturnReason::Withdrawal->value && $return->status === ReturnStatus::AwaitingShipment->value && $return->shipment_proof_at !== null;
    }

    /**
     * @param  string  $reference  the carrier and the tracking or receipt number
     *
     * @throws ReturnRequestException the request takes no proof, or the reference is empty
     */
    public function record(string $returnPublicId, string $reference, ?int $actorId): void
    {
        $reference = mb_substr(trim($reference), 0, 128);

        DB::transaction(function () use ($returnPublicId, $reference, $actorId): void {
            $return = DB::table('returns')->where('public_id', $returnPublicId)->lockForUpdate()->firstOrFail();

            if (! $this->mayRecord($return) || $reference === '') {
                throw ReturnRequestException::notAllowed((string) $return->status, 'shipment_proof');
            }

            DB::table('returns')->where('id', $return->id)->update(['shipment_proof_at' => now(), 'shipment_proof_reference' => $reference, 'shipment_proof_by_user_id' => $actorId, 'updated_at' => now()]);
            $this->audit->record('returns', 'shipment_proof_recorded', 'Proof of return shipment recorded', ['return' => $returnPublicId, 'reference' => $reference]);
        });

        $this->alerts->toHolders(self::STAFF_PERMISSION, new StaffNotice(
            (string) __('consumer_rights_admin.proof_title', [], 'tr'), StaffNoticeLevel::Warning, (string) __('consumer_rights_admin.proof_body', ['reference' => $reference], 'tr'),
            (string) __('returns_admin.open', [], 'tr'), $this->links->returnRequest($returnPublicId),
        ));
    }
}
