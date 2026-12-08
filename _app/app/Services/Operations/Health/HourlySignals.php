<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * Small per-hour counters for things only the running request can see (slow queries, database deadlocks). They live in the
 * file cache of the alert channel, so recording one never needs the database that may be the problem.
 */
final class HourlySignals
{
    public const string DEADLOCKS = 'deadlocks';

    public const string SLOW_REQUEST_MS = 'slow_request_ms';

    public const string CARRIER_ERRORS = 'carrier_errors';

    private const int KEEP_MINUTES = 130;

    public function add(string $signal): void
    {
        $store = $this->store();
        $key = $this->key($signal, 0);
        $store->put($key, (int) $store->get($key, 0) + 1, now()->addMinutes(self::KEEP_MINUTES));
    }

    public function keepHighest(string $signal, int $value): void
    {
        $store = $this->store();
        $key = $this->key($signal, 0);
        $store->put($key, max($value, (int) $store->get($key, 0)), now()->addMinutes(self::KEEP_MINUTES));
    }

    /**
     * Sum over the current and the previous clock hour, so a spike is not forgotten when the hour turns.
     */
    public function total(string $signal): int
    {
        return (int) $this->store()->get($this->key($signal, 0), 0) + (int) $this->store()->get($this->key($signal, 1), 0);
    }

    public function highest(string $signal): int
    {
        return max((int) $this->store()->get($this->key($signal, 0), 0), (int) $this->store()->get($this->key($signal, 1), 0));
    }

    private function key(string $signal, int $hoursAgo): string
    {
        return 'ops.signal.'.$signal.'.'.now('UTC')->subHours($hoursAgo)->format('YmdH');
    }

    private function store(): Repository
    {
        return Cache::store(config()->string('ops_alert.throttle_cache_store'));
    }
}
