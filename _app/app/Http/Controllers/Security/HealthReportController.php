<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Services\Operations\Health\HealthSnapshot;
use App\Services\Operations\SchedulerHeartbeat;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The detailed health report for an outside watcher (monitoring.md section 2): the stored result of the last `ops:health`
 * run and the heartbeat age; metric codes only, no personal data. It exists only while `HEALTHCHECK_TOKEN` is set, and a
 * request without the token gets the same 404 as an unknown address. It needs no database, session or settings.
 */
final class HealthReportController
{
    public const string TOKEN_HEADER = 'X-Healthcheck-Token';

    public function __invoke(Request $request, SchedulerHeartbeat $heartbeat, HealthSnapshot $snapshot): JsonResponse
    {
        $token = config('ops_alert.healthcheck_token');

        abort_unless(is_string($token) && $token !== '' && hash_equals($token, (string) $request->header(self::TOKEN_HEADER)), 404);

        $lastRun = $heartbeat->lastRunAt();
        $result = $snapshot->read();

        return response()->json([
            'heartbeat_age_seconds' => $lastRun instanceof CarbonImmutable ? (int) $lastRun->diffInSeconds(CarbonImmutable::now('UTC')) : null,
            'heartbeat_stale' => $heartbeat->isStale(),
            'checked_at' => $result['checked_at'] ?? null,
            'findings' => $result['findings'] ?? [],
        ])->header('Cache-Control', 'no-store');
    }
}
