<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention;

use App\Services\Audit\AuditLogger;
use App\Services\Privacy\Retention\Steps\AbandonedCheckoutStep;
use App\Services\Privacy\Retention\Steps\AppointmentContactStep;
use App\Services\Privacy\Retention\Steps\BankStatementLineStep;
use App\Services\Privacy\Retention\Steps\BankTransferReceiptStep;
use App\Services\Privacy\Retention\Steps\BuyerKeyStep;
use App\Services\Privacy\Retention\Steps\CodRefusalStep;
use App\Services\Privacy\Retention\Steps\ContactMessageStep;
use App\Services\Privacy\Retention\Steps\CookieConsentStep;
use App\Services\Privacy\Retention\Steps\ExpiredCredentialStep;
use App\Services\Privacy\Retention\Steps\FinancialAuditLogStep;
use App\Services\Privacy\Retention\Steps\OrderContactStep;
use App\Services\Privacy\Retention\Steps\PrivacyRequestStep;
use App\Services\Privacy\Retention\Steps\ReturnRequestStep;
use App\Services\Privacy\Retention\Steps\ServiceRequestStep;
use App\Services\Reconciliation\ReconciliationRuns;
use Illuminate\Contracts\Container\Container;
use Throwable;

/**
 * The periodic destruction run (RET-02, RET-06, RET-09). A held-back category is ended only when its own period is set or
 * counsel confirmed the defaults; otherwise the run only counts what would be ended. The report and the audit entry hold
 * numbers, never personal data.
 */
final readonly class RetentionRun
{
    public const string CHECK_KEY = 'retention_purge';

    /** @var list<class-string<RetentionStep>> */
    private const array STEPS = [
        ExpiredCredentialStep::class, BuyerKeyStep::class, CodRefusalStep::class, CookieConsentStep::class, OrderContactStep::class,
        AppointmentContactStep::class, ServiceRequestStep::class, ReturnRequestStep::class, PrivacyRequestStep::class,
        ContactMessageStep::class,
        BankTransferReceiptStep::class, BankStatementLineStep::class, AbandonedCheckoutStep::class, FinancialAuditLogStep::class,
    ];

    public function __construct(private Container $container, private RetentionPeriods $periods, private AuditLogger $audit, private ReconciliationRuns $runs) {}

    /**
     * @return list<array{category: string, mode: 'ended'|'dry_run', rows: int}>
     */
    public function run(bool $dryRunOnly = false): array
    {
        // RET-09: the whole run is also a `reconciliation_runs` row, so a run that broke halfway stays visible.
        $runId = $this->runs->start(self::CHECK_KEY);

        try {
            $report = array_map(fn (string $step): array => $this->apply($step, $dryRunOnly), self::STEPS);
        } catch (Throwable $exception) {
            $this->runs->fail($runId);

            throw $exception;
        }

        $this->runs->finish($runId, count(self::STEPS), 0);

        return $this->record($report, $dryRunOnly, $runId);
    }

    /**
     * One category on its own schedule, behind the same confirmation gate as the whole run.
     *
     * @param  class-string<RetentionStep>  $step
     * @return array{category: string, mode: 'ended'|'dry_run', rows: int}
     */
    public function runStep(string $step): array
    {
        return $this->record([$this->apply($step, false)], false, null)[0];
    }

    /**
     * @param  class-string<RetentionStep>  $class
     * @return array{category: string, mode: 'ended'|'dry_run', rows: int}
     */
    private function apply(string $class, bool $dryRunOnly): array
    {
        $step = $this->container->make($class);
        $ends = ! $dryRunOnly && (! $step->needsConfirmation() || $step->periodIsSet() || $this->periods->confirmed());

        return ['category' => $step->key(), 'mode' => $ends ? 'ended' : 'dry_run', 'rows' => $ends ? $step->end() : $step->countDue()];
    }

    /**
     * @param  list<array{category: string, mode: 'ended'|'dry_run', rows: int}>  $report
     * @return list<array{category: string, mode: 'ended'|'dry_run', rows: int}>
     */
    private function record(array $report, bool $dryRunOnly, ?int $runId): array
    {
        $this->audit->record('privacy', 'retention_purge', 'Retention run', ['report' => $report, 'dry_run_only' => $dryRunOnly] + ($runId === null ? [] : ['reconciliation_run' => $runId]));

        return $report;
    }
}
