<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use Illuminate\Support\Facades\DB;

/**
 * M4 (oldest waiting job of the database queue) and M5 (jobs that failed within the last hour). With another queue driver the
 * waiting time cannot be read from the database and M4 stays silent.
 */
final class QueueProbe implements HealthProbe
{
    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        return array_values(array_filter([$this->oldestWaiting(), $this->recentFailures()]));
    }

    private function oldestWaiting(): ?HealthFinding
    {
        if (config('queue.default') !== 'database') {
            return null;
        }

        $oldest = DB::connection(config('queue.connections.database.connection'))->table(config()->string('queue.connections.database.table'))
            ->whereNull('reserved_at')->where('available_at', '<=', now()->getTimestamp())->min('available_at');

        return $oldest === null ? null : Threshold::above('queue_wait_minutes')->judge(intdiv(now()->getTimestamp() - (int) $oldest, 60), 'M4', HealthFinding::P2, 'The oldest waiting job has waited :value minutes (limit :limit).');
    }

    private function recentFailures(): ?HealthFinding
    {
        $count = DB::connection(config('queue.failed.database'))->table(config()->string('queue.failed.table'))->where('failed_at', '>=', now()->subHour())->count();

        return Threshold::atLeast('failed_jobs_hour')->judge($count, 'M5', HealthFinding::P2, ':value job(s) failed within the last hour (limit :limit).');
    }
}
