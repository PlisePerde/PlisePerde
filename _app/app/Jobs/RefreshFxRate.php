<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Regions\FxUpdater;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Brings one currency's exchange rate up to date in the background, so a visitor's page never waits for the rate source (S5-031).
 * Unique per currency while queued: many visitors on a stale rate enqueue it once.
 */
final class RefreshFxRate implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 45;

    /** The next visitor or nightly run tries again; a retry storm against the rate source helps no one. */
    public int $tries = 1;

    public function __construct(public readonly string $currency)
    {
        $this->onQueue(QueueName::Default->value);
    }

    public function uniqueId(): string
    {
        return $this->currency;
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(FxUpdater $updater): void
    {
        $updater->refreshOne($this->currency);
    }
}
