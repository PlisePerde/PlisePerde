<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\Activity;
use Spatie\Activitylog\Actions\CleanActivityLogAction;

/**
 * `activitylog:clean` with the retention rules of docs/04-database/data-retention.md: ordinary audit entries go after
 * `activitylog.clean_after_days`, while the entries that prove money, invoices, measurement approvals, legal texts and privacy
 * requests are never deleted automatically. Their ten year period (ADR 0139) only ends by a step a lawyer has confirmed (RET-02).
 */
final class RetainingCleanActivityLog extends CleanActivityLogAction
{
    protected function deleteOldActivities(string $cutOffDate, ?string $logName): int
    {
        $deleted = Activity::query()
            ->where('created_at', '<', $cutOffDate)
            ->when($logName !== null, static fn ($query) => $query->where('log_name', $logName))
            ->where(static fn ($query) => $query->whereNull('log_name')->orWhereNotIn('log_name', config()->array('activitylog.kept_logs')))
            ->delete();

        return is_int($deleted) ? $deleted : 0;
    }
}
