<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Reconciliation\ReconciliationChecks;
use App\Services\Reconciliation\ReconciliationSweep;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * The "run the reports now" button of the findings screen: the sweep of all checks can be long on big data, so it runs in
 * the queue and the screen only starts it. Two clicks in a row run one sweep.
 */
final class RunReconciliationChecks implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 540;

    /** The nightly `ops:reconcile` tries again. */
    public int $tries = 1;

    /** Seconds the uniqueness lock lives at most, so a lost job never blocks a new run for good. */
    public int $uniqueFor = 600;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function __construct()
    {
        $this->onQueue(QueueName::Low->value);
    }

    public function uniqueId(): string
    {
        return 'reconciliation-sweep';
    }

    public function handle(ReconciliationChecks $checks, ReconciliationSweep $sweep): void
    {
        $sweep->run($checks->all());
    }
}
