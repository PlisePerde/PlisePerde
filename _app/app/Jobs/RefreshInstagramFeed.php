<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Social\InstagramFeed;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Reads the Instagram posts into the cache in the background, so no visitor's page waits for the Graph API (S5-073).
 * Unique while queued: a crowd on an empty cache queues it once.
 */
final class RefreshInstagramFeed implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 45;

    /** A failed read is remembered by the feed itself for a few minutes; a retry would only repeat it. */
    public int $tries = 1;

    public function __construct()
    {
        $this->onQueue(QueueName::Low->value);
    }

    public function uniqueId(): string
    {
        return 'instagram-feed';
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

    public function handle(InstagramFeed $feed): void
    {
        $feed->warm();
    }
}
