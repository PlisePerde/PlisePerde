<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Operations\MemoryLimit;
use App\Services\Seo\SeoReportSnapshot;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Audits the whole catalogue for the SEO report in the queue and keeps the result for the report page (SEO-02-0130). Unique while
 * queued, so a button pressed twice and the schedule never run two audits at once.
 */
final class BuildSeoReport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 540;

    /** The next scheduled run tries again. */
    public int $tries = 1;

    /** Seconds the uniqueness lock lives at most, so a lost job never blocks the report for good. */
    public int $uniqueFor = 600;

    public function __construct()
    {
        $this->onQueue(QueueName::Low->value);
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(SeoReportSnapshot $snapshot): void
    {
        // The audit holds the whole catalogue; the worker command line is often left on the 128M default.
        app(MemoryLimit::class)->atLeast(config()->string('ops.queue_worker.memory_limit'));

        $snapshot->build();
    }
}
