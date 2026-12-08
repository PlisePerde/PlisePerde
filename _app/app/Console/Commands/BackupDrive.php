<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BackupTrigger;
use App\Services\Backup\BackupException;
use App\Services\Backup\Drive\DriveBackupShipper;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('backup:drive {--force : Send now even when the interval has not passed}')]
#[Description('Send a full backup to Google Drive when the interval of settings: backup.drive_interval_days has passed')]
final class BackupDrive extends Command
{
    public function handle(DriveBackupShipper $shipper): int
    {
        if (! $shipper->isEnabled()) {
            $this->components->info('The Google Drive copy is switched off (settings: backup.drive_enabled).');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $shipper->isDue()) {
            $this->components->info('The Google Drive copy is not due yet.');

            return self::SUCCESS;
        }

        try {
            $file = $shipper->ship($this->option('force') ? BackupTrigger::Manual : BackupTrigger::Schedule);
        } catch (BackupException $exception) {
            $this->components->error('Google Drive upload failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf('%s sent to Google Drive (%d bytes).', $file->name, $file->sizeBytes));

        return self::SUCCESS;
    }
}
