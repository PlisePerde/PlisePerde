<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupType;
use App\Settings\BackupSettings;

/**
 * One reading point for backup configuration: values that admins change come from settings, structural values from config.
 */
final readonly class BackupConfig
{
    public function __construct(private BackupSettings $settings) {}

    public function archivePassword(): string
    {
        $password = $this->settings->archive_password;

        if ($password === null || $password === '') {
            throw new BackupException('The archive password is not set (settings: backup.archive_password); unencrypted backups are refused (BCK-02).');
        }

        return $password;
    }

    /**
     * @return list<string>
     */
    public function destinations(): array
    {
        $names = array_values(array_filter($this->settings->destinations, is_string(...)));

        return $names === [] ? [BackupDestinations::LOCAL] : $names;
    }

    public function notificationEmail(): ?string
    {
        $email = $this->settings->notification_email;

        return $email === null || $email === '' ? null : $email;
    }

    /**
     * The type the scheduled daily run makes (user decision 27.11.2026: one backup a day).
     */
    public function dailyType(): BackupType
    {
        return BackupType::tryFrom($this->settings->daily_type) ?? throw new BackupException('settings: backup.daily_type must be one of db, files, full.');
    }

    /**
     * Age limit of the daily backup before it counts as stale.
     */
    public function maxAgeHours(): int
    {
        return $this->settings->health_max_age_hours ?? config()->integer('ops_backup.health.max_age_hours');
    }

    /**
     * How many archives of each type stay on each destination; never less than one.
     */
    public function retentionCount(): int
    {
        return max(1, $this->settings->retention_count);
    }

    /**
     * @return list<string> top-level folders of the files source that are never archived
     */
    public function fileExcludes(): array
    {
        return array_values(array_filter((array) config('ops_backup.files.exclude'), is_string(...)));
    }

    public function onlyLocal(): bool
    {
        return array_filter($this->destinations(), static fn (string $name): bool => $name !== BackupDestinations::LOCAL) === [];
    }
}
