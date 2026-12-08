<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Feeds M21 and M22 from inside the running application: the cumulative query time of a request (counted once per level of
 * `ops_alert.thresholds.query_time_ms`; the log line is SlowQueryMonitor's) and MySQL deadlocks and lock wait timeouts that reach the exception handler.
 */
final readonly class QuerySignals
{
    /** MySQL error numbers: lock wait timeout exceeded, deadlock found. */
    private const array LOCK_ERRORS = [1205, 1213];

    public function __construct(private HourlySignals $signals) {}

    public function watchSlowRequests(): void
    {
        foreach (config()->array('ops_alert.thresholds.query_time_ms') as $milliseconds) {
            DB::whenQueryingForLongerThan((int) $milliseconds, function (Connection $connection): void {
                $spent = (int) ceil($connection->totalQueryDuration());
                rescue(fn () => $this->signals->keepHighest(HourlySignals::SLOW_REQUEST_MS, $spent));
            });
        }
    }

    public function recordFailure(QueryException $exception): void
    {
        if (in_array((int) ($exception->errorInfo[1] ?? 0), self::LOCK_ERRORS, true)) {
            rescue(fn () => $this->signals->add(HourlySignals::DEADLOCKS));
        }
    }
}
