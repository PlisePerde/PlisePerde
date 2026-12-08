<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Data\Payments\PaymentFinding;
use App\Enums\ReconciliationStatus;
use App\Services\Notifications\StaffAlerts;
use App\Services\Reconciliation\FindingSeverity;
use App\Services\Reconciliation\ReconciliationRuns;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The operator review queue of payments (ODM-10, ODM-14, ODM-48): each difference is written once while it stays open, and the
 * staff who may process refunds are told when a new one appears. A finding is only information; nothing is corrected by itself.
 */
final readonly class PaymentFindings
{
    private const string PERMISSION = 'process_refund';

    private const int DETAIL_LENGTH = 1000;

    /**
     * Records a finding found outside a reconciliation run (a notification, a reconciler) under a one-check run of its own.
     *
     * @return bool whether a new finding was opened
     */
    public function report(PaymentFinding $finding): bool
    {
        if ($this->seenAgain($finding)) {
            return false;
        }

        $runId = $this->startRun($finding->checkKey);
        $this->store($runId, $finding);
        $this->finishRun($runId, 1, 1);
        DB::afterCommit(fn () => $this->alert($finding));

        return true;
    }

    public function __construct(private ReconciliationRuns $runs, private StaffAlerts $alerts, private PaymentFindingContext $context) {}

    public function startRun(string $checkKey): int
    {
        return $this->runs->start($checkKey);
    }

    public function finishRun(int $runId, int $checked, int $found): void
    {
        $this->runs->finish($runId, $checked, $found);
    }

    public function failRun(int $runId): void
    {
        $this->runs->fail($runId);
    }

    /**
     * Adds the finding to a run unless the same difference is already waiting.
     *
     * @return bool whether it was new
     */
    public function addToRun(int $runId, PaymentFinding $finding): bool
    {
        if ($this->seenAgain($finding)) {
            return false;
        }

        $this->store($runId, $finding);
        DB::afterCommit(fn () => $this->alert($finding));

        return true;
    }

    /**
     * Whether the same difference is already waiting; if so only the time it was last seen moves. Its detail and values stay as
     * first written, so they keep describing each other.
     */
    private function seenAgain(PaymentFinding $finding): bool
    {
        $waiting = DB::table('reconciliation_findings')->where('check_key', $finding->checkKey)->where('subject_key', $this->subjectOf($finding))->where('status', '<>', ReconciliationStatus::Resolved->value);

        if (! $waiting->exists()) {
            return false;
        }

        $waiting->update(['last_seen_at' => now()]);

        return true;
    }

    private function subjectOf(PaymentFinding $finding): string
    {
        return Str::limit($finding->subjectKey, 128, '');
    }

    private function store(int $runId, PaymentFinding $finding): void
    {
        DB::table('reconciliation_findings')->insert($this->context->of($finding->subjectKey) + [
            // A new ULID is written in upper case already (DBC-19).
            'public_id' => (string) Str::ulid(), 'reconciliation_run_id' => $runId, 'check_key' => $finding->checkKey, 'subject_key' => $this->subjectOf($finding),
            'expected_value' => $finding->expected, 'actual_value' => $finding->actual, 'detail' => Str::limit($finding->detail, self::DETAIL_LENGTH - 3),
            'status' => ReconciliationStatus::Open->value, 'severity' => FindingSeverity::for($finding->checkKey)->value, 'created_at' => now(), 'last_seen_at' => now(),
        ]);
    }

    private function alert(PaymentFinding $finding): void
    {
        $replace = ['check' => (string) __('order_ops.findings.checks.'.$finding->checkKey, [], 'tr'), 'subject' => $finding->subjectKey];
        $notice = new StaffNotice((string) __('order_ops.findings.alert', $replace, 'tr'), StaffNoticeLevel::Warning, $finding->detail.' '.__('order_ops.findings.guidance.'.$finding->checkKey, [], 'tr'));

        $this->alerts->toHolders(self::PERMISSION, $notice);
    }
}
