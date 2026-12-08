<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use Illuminate\Support\Facades\DB;

/**
 * The only writer of `reconciliation_runs`: every check, stock or money, leaves a run that says what it looked at (SSY-09).
 */
final class ReconciliationRuns
{
    public function start(string $checkKey): int
    {
        return (int) DB::table('reconciliation_runs')->insertGetId(['check_key' => $checkKey, 'status' => 'running', 'started_at' => now()]);
    }

    /**
     * @param  int|null  $checked  records looked at; null for equations that are read as a whole
     */
    public function finish(int $runId, ?int $checked, int $found): void
    {
        DB::table('reconciliation_runs')->where('id', $runId)->update(['status' => $found === 0 ? 'passed' : 'findings', 'finished_at' => now(), 'checked_count' => $checked, 'finding_count' => $found]);
    }

    public function fail(int $runId): void
    {
        DB::table('reconciliation_runs')->where('id', $runId)->update(['status' => 'failed', 'finished_at' => now()]);
    }
}
