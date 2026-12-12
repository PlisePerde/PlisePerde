<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Operations\MemoryLimit;
use App\Services\Seo\SeoDocumentWarmer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rebuilds the sitemaps and llms files in the queue after a content change (AI-16, sitemap-robots.md §1). Unique while queued.
 */
final class WarmSeoDocuments implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 540;

    /** The next scheduled run tries again. */
    public int $tries = 1;

    /** Seconds the uniqueness lock lives at most, so a lost job never blocks warming for good. */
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

    public function handle(SeoDocumentWarmer $warmer): void
    {
        // Every sitemap page of every language is rendered here; the worker command line is often left on the 128M default.
        app(MemoryLimit::class)->atLeast(config()->string('ops.queue_worker.memory_limit'));

        $warmer->warm();
    }
}
