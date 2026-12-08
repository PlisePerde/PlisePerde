<?php

declare(strict_types=1);

namespace App\Services\Operations;

use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Warns once per request or queue job when the database time of that unit adds up past the threshold (caching-performance.md
 * section 7). Only timings and the place are logged: SQL text and bindings can carry personal data.
 */
final readonly class SlowQueryMonitor
{
    public function register(): void
    {
        $threshold = config()->integer('ops.slow_queries.threshold_ms');

        if ($threshold <= 0) {
            return;
        }

        DB::whenQueryingForLongerThan($threshold, static function (Connection $connection, QueryExecuted $query) use ($threshold): void {
            Log::warning('Slow database time', [
                'connection' => $connection->getName(),
                'threshold_ms' => $threshold,
                'total_ms' => round((float) $connection->totalQueryDuration(), 1),
                'last_query_ms' => round((float) $query->time, 1),
                'where' => app()->runningInConsole() ? 'console' : request()->method().' '.(request()->route()?->uri() ?? 'unmatched'),
            ]);
        });
    }
}
