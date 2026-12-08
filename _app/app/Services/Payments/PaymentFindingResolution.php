<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Payments\PaymentFinding;
use App\Enums\ReconciliationStatus;
use App\Models\ReconciliationFinding;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * An operator closes a finding of the payment review queue with a note (SSY-09). Nothing is corrected by itself; the one correction
 * offered is declaring a still unknown payment attempt failed, after the operator checked the provider's panel. It is recorded as
 * "not found at the provider", so a verified capture that arrives later still settles it and is compensated (RD-S3-011).
 */
final readonly class PaymentFindingResolution
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * The id of the unknown attempt the finding is about, when it may be declared failed.
     */
    public function closableAttemptId(ReconciliationFinding $finding): ?int
    {
        if ($finding->check_key !== PaymentFinding::UNRESOLVED_OPERATION || ! str_starts_with($finding->subject_key, PaymentFinding::ATTEMPT_SUBJECT)) {
            return null;
        }

        $id = (int) substr($finding->subject_key, strlen(PaymentFinding::ATTEMPT_SUBJECT));

        return DB::table('payment_attempts')->where('id', $id)->where('status', 'unknown')->exists() ? $id : null;
    }

    /**
     * @param  string  $reason  why it is closed (corrected, confirmed_at_provider, false_alarm); there is no column for it, so
     *                          it opens the note and is a field of its own in the audit log
     * @return bool false when the finding was already resolved
     */
    public function resolve(ReconciliationFinding $finding, User $actor, string $note, bool $closeAsFailed, string $reason): bool
    {
        return DB::transaction(function () use ($finding, $actor, $note, $closeAsFailed, $reason): bool {
            $claimed = DB::table('reconciliation_findings')->where('id', $finding->id)->where('status', '<>', ReconciliationStatus::Resolved->value)
                ->update(['status' => ReconciliationStatus::Resolved->value, 'resolved_by_user_id' => $actor->id, 'resolution_note' => '['.__('order_ops.findings.reasons.'.$reason, [], 'tr').'] '.$note, 'resolved_at' => now()]);

            if ($claimed !== 1) {
                return false;
            }

            $attemptId = $closeAsFailed ? $this->closableAttemptId($finding) : null;

            if ($attemptId !== null) {
                $this->failAttempt($attemptId, $finding->id);
            }

            $this->audit->record('payment', 'finding_resolved', 'Payment review finding resolved', ['check' => $finding->check_key, 'subject' => $finding->subject_key, 'reason' => $reason, 'note' => $note, 'attempt_closed' => $attemptId !== null], $finding, $actor);

            return true;
        });
    }

    private function failAttempt(int $attemptId, int $findingId): void
    {
        $now = now();
        $code = UnknownPaymentReconciler::NOT_FOUND_AT_PROVIDER;
        DB::table('payment_attempts')->where('id', $attemptId)->where('status', 'unknown')->update(['status' => 'failed', 'failure_code' => $code, 'updated_at' => $now]);
        DB::table('payment_operations')->where('payment_attempt_id', $attemptId)->where('kind', 'capture')->where('status', 'unknown')->update(['status' => 'failed', 'last_error_code' => $code, 'resolved_at' => $now, 'updated_at' => $now]);
        DB::table('reconciliation_findings')->where('id', $findingId)->update(['resolution_operation_key' => 'attempt:'.$attemptId.':operator_failed']);
    }
}
