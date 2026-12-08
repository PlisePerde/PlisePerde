<?php

declare(strict_types=1);

namespace App\Actions\Reconciliation;

use App\Enums\ReconciliationStatus;
use App\Models\ReconciliationFinding;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Takes an open difference over with a written reason (MON-07): the alert stops, the numbers are corrected by the module's own
 * reasoned operation, and a later report resolves the row. Safe to repeat: only an open row changes and is logged.
 */
final readonly class AcknowledgeReconciliationFinding
{
    public const string LOG = 'reconciliation';

    public const string EVENT = 'reconciliation_acknowledged';

    public function __construct(private AuditLogger $audit) {}

    /**
     * @return bool false when the row was no longer open
     */
    public function handle(ReconciliationFinding $finding, User $by, string $note): bool
    {
        return DB::transaction(function () use ($finding, $by, $note): bool {
            $changed = ReconciliationFinding::query()->whereKey($finding->getKey())->where('status', ReconciliationStatus::Open->value)
                ->update(['status' => ReconciliationStatus::Acknowledged->value, 'resolved_by_user_id' => $by->getKey(), 'resolution_note' => $note]);

            if ($changed !== 1) {
                return false;
            }

            $this->audit->record(self::LOG, self::EVENT, 'Reconciliation difference taken over', ['check' => $finding->check_key, 'subject_key' => $finding->subject_key, 'note' => $note], $finding, $by);

            return true;
        });
    }
}
