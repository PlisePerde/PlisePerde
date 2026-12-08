<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BackupTrigger;
use App\Enums\BackupType;
use App\Services\Backup\BackupConfig;
use App\Services\Backup\BackupException;
use App\Services\Backup\BackupRunner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:backup {type? : db, files or full; without it the daily type of settings: backup.daily_type} {--trigger=manual : schedule, manual or pre_migration (recorded in backup_runs)}')]
#[Description('Create one encrypted backup of the given type and copy it to every configured destination')]
final class OpsBackup extends Command
{
    public function handle(BackupRunner $runner, BackupConfig $config): int
    {
        $requested = $this->argument('type');
        $type = is_string($requested) ? BackupType::tryFrom($requested) : rescue($config->dailyType(...), null, false);

        if (! $type instanceof BackupType) {
            $this->components->error('Type must be one of: '.implode(', ', array_column(BackupType::cases(), 'value')).'.');

            return self::INVALID;
        }

        $trigger = BackupTrigger::tryFrom((string) $this->option('trigger'));

        if (! $trigger instanceof BackupTrigger) {
            $this->components->error('Trigger must be one of: '.implode(', ', array_column(BackupTrigger::cases(), 'value')).'.');

            return self::INVALID;
        }

        try {
            $result = $runner->run($type, $trigger);
        } catch (BackupException $exception) {
            $this->components->error('Backup failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf('%s created (%d bytes in %.1f s) on: %s.', $result->name, $result->sizeBytes, $result->seconds, implode(', ', $result->destinations)));

        if (! $result->offsite) {
            $this->components->warn('No offsite destination is configured; a backup that stays on this server is not a backup (BCK-03).');
        }

        return self::SUCCESS;
    }
}
