<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\Activity;
use Carbon\CarbonInterface;

/**
 * Counter behind the failed sign-in burst metric M26 (docs/10-operations/monitoring.md): failed attempts
 * and lockouts recorded in the audit log within a time window.
 */
final class FailedLoginBurst
{
    public function count(CarbonInterface $since): int
    {
        return Activity::query()
            ->where('log_name', 'auth')
            ->whereIn('event', ['login_failed', 'lockout'])
            ->where('created_at', '>=', $since)
            ->count();
    }
}
