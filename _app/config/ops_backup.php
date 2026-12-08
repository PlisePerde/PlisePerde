<?php

declare(strict_types=1);
use App\Services\Backup\Drive\FakeDriveStore;
use App\Services\Backup\Drive\GoogleDriveStore;

return [

    /*
    |--------------------------------------------------------------------------
    | Backup paths (BCK-15: never below public/ or any web-reachable path)
    |--------------------------------------------------------------------------
    | `local_root` is the on-server copy; `temp_path` holds dumps and archives while a run is in progress.
    | Both sit outside storage/app so a files backup never archives backups.
    */

    'local_root' => storage_path('backups'),
    'temp_path' => storage_path('backup-temp'),
    'rehearsal_log' => storage_path('backups/rehearsals.jsonl'),

    /*
    |--------------------------------------------------------------------------
    | Files backup source (BCK-01) and exclusions relative to the source
    |--------------------------------------------------------------------------
    */

    'files' => [
        'source' => storage_path('app'),
        'exclude' => ['backup-temp'],
        // File names that never enter an archive (besides `.env` and `.env.*`).
        'secret_names' => ['auth.json', 'environment.yaml'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database dump
    |--------------------------------------------------------------------------
    */

    'dump' => [
        'mysqldump_binary' => env('BACKUP_MYSQLDUMP_BINARY', 'mysqldump'),
        'mysql_binary' => env('BACKUP_MYSQL_BINARY', 'mysql'),
        'timeout_seconds' => 600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Schedule (user decision 27.11.2026, Q-07): one backup a day; what it holds, how many are kept and how often a
    | full backup goes to Google Drive are settings (`backup.daily_type`, `backup.retention_count`,
    | `backup.drive_interval_days`). Only the clock times live here, in the application timezone.
    |--------------------------------------------------------------------------
    */

    'schedule' => [
        'daily_at' => env('BACKUP_DAILY_AT', '00:40'),
        'drive_at' => env('BACKUP_DRIVE_AT', '01:40'),
        'clean_at' => env('BACKUP_CLEAN_AT', '02:30'),
        'monitor_at' => env('BACKUP_MONITOR_AT', '02:45'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Health check (BCK-05): `max_age_hours` is the limit for the daily backup (`settings: backup.health_max_age_hours`
    | overrides it); the other types are made by hand and are never reported as missing or stale.
    |--------------------------------------------------------------------------
    */

    // BCK-06: how long a migration may hold the backup lock, and how long it waits for a running backup.
    'migration_lock' => [
        'seconds' => 3600,
        'wait_seconds' => 1200,
    ],

    'health' => [
        'max_age_hours' => 26,
        'size_deviation_percent' => 50,
        'size_baseline_count' => 7,
        'size_baseline_minimum' => 2,
        // The size of the space bought for the archives, in bytes; empty leaves the quota check off.
        'quota_bytes' => env('BACKUP_QUOTA_BYTES') !== null && env('BACKUP_QUOTA_BYTES') !== '' ? (int) env('BACKUP_QUOTA_BYTES') : null,
        // A daily backup that runs longer than this is reported, so the window and type are looked at again.
        'max_duration_minutes' => 240,
        'quota_warning_percent' => 80,
        'rehearsal_max_age_days' => 31,
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Drive (T-1B.11.06): Drive API v3 over the HTTP client, no package. The folder id and the credentials are
    | encrypted settings (`backup.drive_folder_id`, `backup.drive_credentials`); everything here is structural.
    | `chunk_bytes` must be a multiple of 256 KiB (resumable upload rule). `fresh_hours`: a local full archive younger
    | than this is sent as it is, otherwise a new one is made first. `grace_hours`: how long after the interval a
    | missing upload becomes a health problem. `retry_hours`: wait after a failed attempt.
    |--------------------------------------------------------------------------
    */

    'drive' => [
        'driver' => env('BACKUP_DRIVE_DRIVER', 'google'),
        'drivers' => [
            'google' => GoogleDriveStore::class,
            'fake' => FakeDriveStore::class,
        ],
        'state_file' => storage_path('backups/drive-state.json'),
        'fake_root' => storage_path('backups/fake-drive'),
        'token_url' => 'https://oauth2.googleapis.com/token',
        'api_url' => 'https://www.googleapis.com/drive/v3',
        'upload_url' => 'https://www.googleapis.com/upload/drive/v3',
        'scope' => 'https://www.googleapis.com/auth/drive',
        'token_lifetime_seconds' => 3600,
        'chunk_bytes' => 32 * 262144,
        'chunk_retries' => 3,
        'timeout_seconds' => 120,
        'page_size' => 100,
        'fresh_hours' => 26,
        'grace_hours' => 26,
        'retry_hours' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Failure mail (Q-40): a mailer that does not depend on the database; null uses the default mailer, and with SMTP the
    | `.env` account (`ops_smtp`) so the panel account is never needed
    |--------------------------------------------------------------------------
    */

    'mailer' => env('BACKUP_MAIL_MAILER', env('MAIL_MAILER') === 'smtp' ? 'ops_smtp' : null),
    'message_limit' => 500,

    /*
    |--------------------------------------------------------------------------
    | Queue jobs ("back up now", "send to Drive now"): the worker stops a job after this many seconds. It must stay below
    | `queue.connections.database.retry_after` (1020) so a slow backup is never started a second time while it still runs.
    |--------------------------------------------------------------------------
    */

    'job_timeout_seconds' => 900,
];
