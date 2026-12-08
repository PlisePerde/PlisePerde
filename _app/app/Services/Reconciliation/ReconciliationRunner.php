<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Contracts\AlertsStaff;
use App\Contracts\ReconciliationCheck;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Data\Reconciliation\Difference;
use App\Enums\ReconciliationStatus;
use App\Models\User;
use App\Services\Notifications\StaffAlerts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs one check and keeps the findings in step with it: a new difference opens a finding, a known one keeps its status with
 * the newest numbers, and a finding the check no longer reports is resolved by this run (monitoring.md section 4, step 4).
 */
final readonly class ReconciliationRunner
{
    public function __construct(private ReconciliationRuns $runs, private StaffAlerts $alerts) {}

    /**
     * @return int number of differences that exist now
     */
    public function run(ReconciliationCheck $check): int
    {
        $runId = $this->runs->start($check->key());

        try {
            $differences = $check->differences();
            $new = DB::transaction(fn (): int => $this->record($runId, $check->key(), $differences));
        } catch (Throwable $exception) {
            $this->runs->fail($runId);

            throw $exception;
        }

        // The reports compare whole equations, so a run counts what it found, not the rows it looked at.
        $this->runs->finish($runId, null, count($differences));

        if ($new > 0 && $check instanceof AlertsStaff) {
            $this->alert($check, $new);
        }

        return count($differences);
    }

    /**
     * @param  list<Difference>  $differences
     * @return int differences that were not open before
     */
    private function record(int $runId, string $checkKey, array $differences): int
    {
        $seen = [];
        $new = 0;

        foreach ($differences as $difference) {
            $activeKey = $checkKey.'|'.$difference->subjectKey.'|'.$difference->detail;
            $seen[] = $activeKey;
            $values = ['expected_value' => $difference->expected, 'actual_value' => $difference->actual, 'last_seen_at' => now()];

            if (DB::table('reconciliation_findings')->where('active_key', $activeKey)->exists()) {
                DB::table('reconciliation_findings')->where('active_key', $activeKey)->update($values);

                continue;
            }

            DB::table('reconciliation_findings')->insert($values + [
                // A new ULID is written in upper case already (DBC-19).
                'public_id' => (string) Str::ulid(),
                'reconciliation_run_id' => $runId,
                'check_key' => $checkKey,
                'subject_key' => $difference->subjectKey,
                'active_key' => $activeKey,
                'detail' => $difference->detail,
                'status' => ReconciliationStatus::Open->value,
                'severity' => FindingSeverity::for($checkKey)->value,
                'created_at' => now(),
            ]);
            $new++;
        }

        DB::table('reconciliation_findings')->where('check_key', $checkKey)->whereNotNull('active_key')->whereNotIn('active_key', $seen)->update([
            'status' => ReconciliationStatus::Resolved->value,
            'active_key' => null,
            'resolution_operation_key' => 'reconciliation_run:'.$runId,
            'resolved_at' => now(),
        ]);

        return $new;
    }

    private function alert(AlertsStaff $check, int $new): void
    {
        $permission = $check->staffPermission();
        $message = (string) __($check->staffMessageKey(), ['count' => $new], config()->string('app.locale'));

        $this->alerts->send(new StaffNotice($message, StaffNoticeLevel::Danger), static fn (User $user): bool => $user->can($permission));
    }
}
