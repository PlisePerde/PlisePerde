<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * User decision 27.11.2026 (Q-07, Q-68): one backup a day, the last seven are kept, and every third day a full backup
 * goes to Google Drive. The per-type cron settings and the daily/weekly/monthly retention were never read by a schedule.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('backup.database_schedule');
        $this->migrator->delete('backup.full_schedule');
        $this->migrator->delete('backup.files_schedule');
        $this->migrator->delete('backup.retention');

        $this->migrator->add('backup.daily_type', 'full');
        $this->migrator->add('backup.retention_count', 7);
        $this->migrator->add('backup.drive_enabled', true);
        $this->migrator->add('backup.drive_interval_days', 3);
        $this->migrator->add('backup.drive_retention_count', 7);
        $this->migrator->addEncrypted('backup.drive_folder_id');
        $this->migrator->addEncrypted('backup.drive_credentials');
    }
};
