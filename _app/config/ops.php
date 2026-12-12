<?php

declare(strict_types=1);
use App\Settings\BackupSettings;
use App\Settings\IntegrationSettings;
use App\Settings\MessagingSettings;
use App\Settings\PaymentSettings;
use App\Settings\SeoSettings;
use App\Settings\ShippingSettings;

return [
    // Environments where stand-in (demo) data is never written. Read by the demo seeders and `demo:company-info`; the Demo seeder folder is not shipped to a server, so the list lives here, where the command can always read it.
    'demo_guarded_environments' => ['production', 'staging'],

    // The PHP command-line binary written into the scheduler cron line; empty uses the binary that runs the command (PHP_BINARY). Set it when the line is made from a web request (php-fpm).
    'php_cli' => env('OPS_PHP_CLI', ''),

    // The day (YYYY-MM-DD) a person confirmed that the live APP_KEY is stored in the password manager (SRL-04). The application
    // cannot see that store, so the launch gate only asks for the confirmation; the key itself is never written here.
    'app_key_backup_confirmed_on' => env('APP_KEY_BACKUP_CONFIRMED_ON', ''),

    /*
    |--------------------------------------------------------------------------
    | Scheduler heartbeat
    |--------------------------------------------------------------------------
    | `ops:heartbeat` stores the last run time in the cache; monitoring raises an
    | alarm when it is older than `stale_after_seconds` (queues-scheduler KUY-13).
    */

    'heartbeat' => [
        'cache_key' => 'ops.scheduler.heartbeat',
        'stale_after_seconds' => 180,
        // Optional "cron monitor" address of an outside service: pinged every minute, so a stopped cron is noticed from outside.
        'ping_url' => env('OPS_HEARTBEAT_PING_URL'),
        'ping_timeout_seconds' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue worker started by the scheduler every minute (ADR-0012)
    |--------------------------------------------------------------------------
    */

    'queue_worker' => [
        'queues' => 'critical,default,notifications,media,low',
        // The second worker drains only these queues, so a long `low` job (sitemap warm-up, SEO audit) never holds back a sign-in code.
        'priority_queues' => 'critical,notifications',
        // The worker stops cleanly after the job that passes this many MB (the framework default of 128 would end it at every heavy job);
        // heavy jobs raise the PHP limit to `memory_limit` themselves (MemoryLimit), so a command line left on 128M still finishes them.
        'memory_mb' => 384,
        'memory_limit' => env('OPS_QUEUE_MEMORY_LIMIT', '512M'),
        'max_time_seconds' => 50,
        'tries' => 3,
        // A job is killed after this many seconds; it must stay shorter than queue.connections.database.retry_after (queues.md, worker timeouts).
        'timeout_seconds' => 960,
    ],

    // Hours the framework's own queue tables keep finished-with-error rows: failed jobs (30 days) and job batches (7 days).
    'prune' => [
        // Rows ended per statement by the retention steps (data-retention.md §3).
        'batch_size' => 1000,
        // One-time sign-in codes are removed after this many days (data-retention.md, OTP row).
        'otp_codes_days' => 30,
        'sessions_grace_days' => 7,
        'failed_jobs_hours' => 720,
        'batches_hours' => 168,
    ],

    /*
    |--------------------------------------------------------------------------
    | Clock times of the daily and monthly scheduler tasks (routes/console.php)
    |--------------------------------------------------------------------------
    | "HH:MM" in UTC like every stored time (AGENTS rule 7); Turkey is UTC+3 all year, so 03:00 is 06:00 there. The times keep
    | the heavy clean-ups out of the shop's busy hours; backup times live in config/ops_backup.php. Operations may change a
    | time here without touching the scheduler file (S7-022).
    */

    /*
    | Expiry of the scheduler's overlap locks in minutes (KUY-06). Without it a crashed run keeps its task locked for a day.
    | `short`: tasks that run every few minutes; `standard`: quarter-hourly to daily tasks; `long`: backups and monthly reports.
    */
    'overlap_minutes' => [
        'short' => 10,
        'standard' => 60,
        'long' => 240,
    ],

    'schedule' => [
        'inventory_reconcile_at' => '03:00',
        'payment_reconciliation_at' => '02:30',
        'orders_reconcile_at' => '03:05',
        'reconcile_at' => '03:20',
        'health_digest_at' => '07:00',
        'log_scan_at' => '07:30',
        'consent_purge_at' => '03:00',
        'return_reminder_at' => '09:00',
        'technical_prune_at' => '03:15',
        // After the nightly backups, and before the next retention run.
        'audit_archive_at' => '02:55',
        'audit_verify_at' => '02:58',
        'search_prune_at' => '04:00',
        'question_votes_prune_at' => '04:10',
        'not_found_prune_at' => '04:20',
        'invoice_keep_alive_at' => '04:30',
        'monthly_report_at' => '05:00',
        'periodic_due_at' => '08:00',
        // Mondays: the report of pictures without an alt text (content.md SCN-14).
        'media_alt_report_at' => '07:30',
        'privacy_deadlines_at' => '09:00',
    ],

    /*
    |--------------------------------------------------------------------------
    | Outbound switches closed by `ops:disable-outbound` (BCK-11)
    |--------------------------------------------------------------------------
    | Settings class => properties set to false (booleans), null (drivers) or [] (lists).
    */

    'outbound' => [
        PaymentSettings::class => ['iyzico_enabled' => false, 'paytr_enabled' => false],
        MessagingSettings::class => ['mail_enabled' => false, 'sms_enabled' => false, 'whatsapp_enabled' => false, 'iys_enabled' => false],
        ShippingSettings::class => ['enabled_carriers' => []],
        IntegrationSettings::class => ['e_invoice_driver' => null, 'ai_provider' => null, 'instagram_access_token' => null, 'meta_capi_access_token' => null],
        BackupSettings::class => ['drive_enabled' => false],
        SeoSettings::class => ['indexnow_enabled' => false, 'merchant_center_enabled' => false],
    ],

    // Database time of one request or job, in milliseconds, past which a warning is logged (caching-performance.md section 7); 0 turns it off.
    'slow_queries' => [
        'threshold_ms' => (int) env('OPS_SLOW_QUERY_MS', 100),
    ],

    /*
    | Metadata lock budget of the migration session on MySQL (migrations-policy.md, MIG-RB-04): a schema change that cannot get its
    | lock within this many seconds fails instead of queueing every following query behind it.
    */
    'migration_lock_wait_seconds' => 10,
];
