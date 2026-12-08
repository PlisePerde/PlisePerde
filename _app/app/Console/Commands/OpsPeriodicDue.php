<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\Periodic\PeriodicTasks;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('ops:periodic-due {--log : Write one warning per overdue task to the log (the scheduler uses this)}')]
#[Description('List the recurring operations tasks that are overdue (security scan, dependency update, Filament entitlement, drills, reports)')]
final class OpsPeriodicDue extends Command
{
    public function handle(PeriodicTasks $tasks): int
    {
        $overdue = 0;
        $rows = [];

        foreach ($tasks->status() as $row) {
            $overdue += $row['overdue'] ? 1 : 0;
            $rows[] = [$row['task'], $row['last_done']?->toDateString() ?? '-', $row['due_at']?->toDateString() ?? 'now', $row['overdue'] ? 'OVERDUE' : 'ok', $row['runbook']];

            if ($row['overdue'] && $this->option('log')) {
                Log::warning('Recurring task overdue: '.$row['task'], ['runbook' => $row['runbook']]);
            }
        }

        $this->table(['task', 'last done', 'due', 'state', 'runbook'], $rows);

        return $overdue === 0 ? self::SUCCESS : self::FAILURE;
    }
}
