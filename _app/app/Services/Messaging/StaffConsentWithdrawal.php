<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * A refusal staff record for someone who asked to be left alone (IYS-20): it goes through the same ledger as every other
 * refusal, so it reaches the İYS queue and the permanent block list. The address is never written to the audit log.
 */
final readonly class StaffConsentWithdrawal
{
    private const string SOURCE = 'staff_request';

    public function __construct(private ConsentLedger $ledger, private AuditLogger $audit) {}

    /**
     * @param  int  $consentId  the current ledger row of the recipient and channel the staff member is looking at
     * @return bool false when the permission is no longer in force
     */
    public function withdraw(int $consentId, string $reason, User $actor): bool
    {
        $row = DB::table('consents')->where('id', $consentId)->first(['recipient_key', 'channel', 'legal_document_version_id', 'user_id']);

        if ($row === null) {
            return false;
        }

        $latest = DB::table('consents')->where('recipient_key', $row->recipient_key)->where('channel', $row->channel)->where('purpose', 'marketing')
            ->orderByDesc('occurred_at')->orderByDesc('id')->value('action');

        if ($latest !== 'granted') {
            return false;
        }

        $this->ledger->withdraw((string) $row->recipient_key, (string) $row->channel, (int) $row->legal_document_version_id, self::SOURCE, $row->user_id === null ? null : (int) $row->user_id);
        $this->audit->record('customers', 'consent_withdrawn_by_staff', 'Marketing permission withdrawn on request', ['consent' => $consentId, 'channel' => (string) $row->channel, 'reason' => $reason], null, $actor);

        return true;
    }
}
