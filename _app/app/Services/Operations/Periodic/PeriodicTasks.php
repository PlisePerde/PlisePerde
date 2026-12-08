<?php

declare(strict_types=1);

namespace App\Services\Operations\Periodic;

use Carbon\CarbonImmutable;

/**
 * Which recurring tasks are overdue. Never done counts as overdue, so a fresh install lists everything once.
 */
final readonly class PeriodicTasks
{
    public function __construct(private PeriodicTaskLedger $ledger) {}

    /**
     * @return list<array{task: string, due_at: CarbonImmutable|null, last_done: CarbonImmutable|null, overdue: bool, runbook: string}>
     */
    public function status(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now('UTC');
        $rows = [];

        foreach (config()->array('periodic_tasks.tasks') as $task => $definition) {
            $last = $this->ledger->last((string) $task);
            $due = $this->dueAt($definition, $last);
            $rows[] = ['task' => (string) $task, 'due_at' => $due, 'last_done' => $last['at'] ?? null, 'overdue' => ! $due instanceof CarbonImmutable || $due->lessThanOrEqualTo($now), 'runbook' => (string) $definition['runbook']];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array{at: CarbonImmutable, note: string|null, valid_until: CarbonImmutable|null}|null  $last
     */
    private function dueAt(array $definition, ?array $last): ?CarbonImmutable
    {
        if ($last === null) {
            return null;
        }

        if (($definition['needs_valid_until'] ?? false) === true && $last['valid_until'] instanceof CarbonImmutable) {
            return $last['valid_until']->subDays(config()->integer('periodic_tasks.warn_before_days'));
        }

        return $last['at']->addDays((int) $definition['interval_days']);
    }
}
