<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class BackupSettings extends Settings
{
    /** The type the daily run makes: `db`, `files` or `full` (App\Enums\BackupType). */
    public string $daily_type;

    /** How many archives of each type stay on each destination; older ones are deleted. */
    public int $retention_count;

    /** @phpstan-var array<int|string, mixed> */
    public array $destinations;

    /** @phpstan-var array<int|string, mixed> */
    public array $destination_credentials;

    public ?string $archive_password = null;

    public ?int $health_max_age_hours = null;

    public ?string $notification_email = null;

    public bool $drive_enabled;

    public int $drive_interval_days;

    public int $drive_retention_count;

    public ?string $drive_folder_id = null;

    /** The Google credentials file as JSON text: a service account key or an authorized user. */
    public ?string $drive_credentials = null;

    public static function group(): string
    {
        return 'backup';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'destination_credentials',
            'archive_password',
            'drive_folder_id',
            'drive_credentials',
        ];
    }
}
