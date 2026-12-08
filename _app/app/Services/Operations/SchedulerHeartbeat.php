<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Models\SchedulerHeartbeatRecord;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;

/**
 * Records and reads the scheduler's last run time (UTC). The cache answers first; `scheduler_heartbeats` keeps the same moment
 * durably, so a flushed cache does not read as a stopped cron.
 */
final readonly class SchedulerHeartbeat
{
    public const string TASK_KEY = 'ops:heartbeat';

    public function __construct(private Repository $cache) {}

    public function record(): CarbonImmutable
    {
        $now = CarbonImmutable::now('UTC');
        $this->cache->forever($this->key(), $now->toIso8601String());
        SchedulerHeartbeatRecord::query()->updateOrCreate(
            ['task_key' => self::TASK_KEY],
            ['last_started_at' => $now, 'last_finished_at' => $now, 'last_status' => 'ok', 'last_duration_ms' => 0],
        );

        return $now;
    }

    public function lastRunAt(): ?CarbonImmutable
    {
        $value = $this->cache->get($this->key());

        if (is_string($value)) {
            return CarbonImmutable::parse($value);
        }

        return SchedulerHeartbeatRecord::query()->where('task_key', self::TASK_KEY)->first()?->last_finished_at;
    }

    public function isStale(): bool
    {
        $lastRun = $this->lastRunAt();

        if (! $lastRun instanceof CarbonImmutable) {
            return true;
        }

        return $lastRun->addSeconds($this->staleAfterSeconds())->lessThan(Carbon::now('UTC'));
    }

    private function key(): string
    {
        return (string) config('ops.heartbeat.cache_key');
    }

    private function staleAfterSeconds(): int
    {
        return (int) config('ops.heartbeat.stale_after_seconds');
    }
}
