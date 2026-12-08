<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Merchant\MerchantFeeds;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rebuilds the Merchant feed files after a settings change that reaches them (SET-08); several saves in a row queue one
 * rebuild. A shop without the Merchant Center connection writes nothing, and before the first feed the scheduled
 * `merchant:feed` writes it.
 */
final class RegenerateMerchantFeeds implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 540;

    /** The next scheduled `merchant:feed` tries again. */
    public int $tries = 1;

    /** Seconds the uniqueness lock lives at most, so a lost job never blocks a rebuild for good. */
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

    public function uniqueId(): string
    {
        return 'merchant-feeds';
    }

    public function handle(MerchantFeeds $feeds): void
    {
        if ($feeds->hasGenerated()) {
            $feeds->refresh(force: true);
        }
    }
}
