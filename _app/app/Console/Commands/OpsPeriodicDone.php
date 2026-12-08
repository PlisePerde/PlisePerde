<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\Periodic\PeriodicTaskLedger;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('ops:periodic-done {task : Task key from config/periodic_tasks.php} {--note= : What was done} {--valid-until= : YYYY-MM-DD, for the Filament update entitlement}')]
#[Description('Record that a recurring operations task was done today')]
final class OpsPeriodicDone extends Command
{
    public function handle(PeriodicTaskLedger $ledger): int
    {
        $task = (string) $this->argument('task');
        $definition = config('periodic_tasks.tasks.'.$task);

        if (! is_array($definition)) {
            $this->components->error('Unknown task. Known: '.implode(', ', array_keys(config()->array('periodic_tasks.tasks'))));

            return self::INVALID;
        }

        $validUntil = null;
        $raw = $this->option('valid-until');

        if (is_string($raw) && $raw !== '') {
            try {
                $validUntil = CarbonImmutable::createFromFormat('!Y-m-d', $raw, 'UTC') ?: null;
            } catch (Throwable) {
                $validUntil = null;
            }

            if (! $validUntil instanceof CarbonImmutable || $validUntil->toDateString() !== $raw) {
                $this->components->error('--valid-until must look like 2027-05-01.');

                return self::INVALID;
            }
        }

        if (($definition['needs_valid_until'] ?? false) === true && ! $validUntil instanceof CarbonImmutable) {
            $this->components->error('This task needs --valid-until (the date the entitlement ends).');

            return self::INVALID;
        }

        $note = $this->option('note');
        $ledger->record($task, is_string($note) && $note !== '' ? $note : null, $validUntil);
        $this->components->info('Recorded: '.$task);

        return self::SUCCESS;
    }
}
