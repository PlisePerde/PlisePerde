<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use App\Services\Operations\SchedulerHeartbeat;
use Carbon\CarbonImmutable;

/**
 * M2: age of the scheduler heartbeat. A heartbeat that was never written counts as stopped.
 */
final readonly class HeartbeatProbe implements HealthProbe
{
    public function __construct(private SchedulerHeartbeat $heartbeat) {}

    public function needsDatabase(): bool
    {
        return false;
    }

    public function findings(): array
    {
        $lastRun = $this->heartbeat->lastRunAt();

        if (! $lastRun instanceof CarbonImmutable) {
            return [new HealthFinding(HealthFinding::P1, 'M2', 'The scheduler heartbeat is stale (cron or queue stopped): none was ever recorded.')];
        }

        $age = (int) $lastRun->diffInSeconds(CarbonImmutable::now('UTC'));
        $finding = Threshold::above('heartbeat_seconds')->judge($age, 'M2', HealthFinding::P1, 'The scheduler heartbeat is stale (cron or queue stopped): :value seconds old (limit :limit).');

        return $finding instanceof HealthFinding ? [$finding] : [];
    }
}
