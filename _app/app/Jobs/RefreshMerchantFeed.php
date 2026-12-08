<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Merchant\MerchantFeeds;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rebuilds one country feed in the queue: after a price, stock or campaign change (§3.2) or when staff press "refresh now" (§4).
 * Unique per feed, so a burst of changes becomes one run and a feed is never built twice at the same time.
 */
final class RefreshMerchantFeed implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    /** A failed run releases itself with a growing wait (see `merchant.retry`); the scheduled `merchant:feed` run stays the last resort. */
    public int $tries;

    /** Seconds the uniqueness lock lives at most, so a lost job never blocks the feed for good. */
    public int $uniqueFor = 900;

    public function __construct(public readonly string $feedKey)
    {
        $this->tries = config()->integer('merchant.retry.tries');
        $this->onQueue(QueueName::Low->value);
    }

    public function uniqueId(): string
    {
        return $this->feedKey;
    }

    /**
     * Exponential waits before another attempt: base, base * factor, base * factor^2 ... (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        $base = config()->integer('merchant.retry.base_seconds');
        $factor = config()->integer('merchant.retry.factor');

        return array_map(static fn (int $attempt): int => $base * $factor ** $attempt, range(0, max(0, config()->integer('merchant.retry.tries') - 2)));
    }

    public function handle(MerchantFeeds $feeds): void
    {
        if ($feeds->runQueued($this->feedKey)) {
            return;
        }

        $waits = $this->backoff();

        if ($this->attempts() <= count($waits)) {
            $this->release($waits[$this->attempts() - 1]);
        }
    }
}
