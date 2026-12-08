<?php

declare(strict_types=1);
use App\Enums\StaffRole;
use App\Services\Operations\Health\Probes\BackupProbe;
use App\Services\Operations\Health\Probes\DebugModeProbe;
use App\Services\Operations\Health\Probes\DiskProbe;
use App\Services\Operations\Health\Probes\ExchangeRateProbe;
use App\Services\Operations\Health\Probes\HeartbeatProbe;
use App\Services\Operations\Health\Probes\LoginBurstProbe;
use App\Services\Operations\Health\Probes\MailDnsProbe;
use App\Services\Operations\Health\Probes\MaintenanceProbe;
use App\Services\Operations\Health\Probes\MerchantFeedProbe;
use App\Services\Operations\Health\Probes\OutboxProbe;
use App\Services\Operations\Health\Probes\PerformanceProbe;
use App\Services\Operations\Health\Probes\QueueProbe;
use App\Services\Operations\Health\Probes\ReconciliationProbe;
use App\Services\Operations\Health\Probes\SearchProbe;
use App\Services\Operations\Health\Probes\SettingsKeysProbe;
use App\Services\Operations\Health\Probes\SmsBalanceProbe;
use App\Services\Operations\Health\Probes\StalledWorkProbe;
use App\Services\Operations\Health\Probes\WebhookProbe;

return [

    /*
    |--------------------------------------------------------------------------
    | P1 alert channel (MON-10): independent of the database, so the recipient and the mailer live in `.env`
    |--------------------------------------------------------------------------
    */

    'email' => env('OPS_ALERT_EMAIL'),

    /*
    | Alerts (errors, uptime probes, backups) go to the active users holding one of these roles (Q-88, user decision
    | 27.11.2026). The `.env` address above is the fallback when the database cannot be read or nobody holds a role.
    | Outside `role_recipient_environments` only the `.env` address is used: a staging database is often a copy of production,
    | and its alerts must not reach production's people.
    */
    'recipient_roles' => [StaffRole::SuperAdmin->value, StaffRole::Admin->value],
    'recipient_status' => 'active',
    'role_recipient_environments' => ['production', 'local', 'testing'],
    'mailer' => env('OPS_ALERT_MAILER', env('MAIL_MAILER') === 'smtp' ? 'ops_smtp' : null),
    'release' => env('APP_RELEASE'),

    /*
    |--------------------------------------------------------------------------
    | Outside watchers (monitoring.md section 2)
    |--------------------------------------------------------------------------
    | The outside "cron monitor" address of `ops:heartbeat` lives in `ops.heartbeat`.
    | `healthcheck_token`: the detailed health report at /ops/health.json answers only to this token; empty switches it off.
    */
    'healthcheck_token' => env('HEALTHCHECK_TOKEN'),

    // The probes of monitoring.md section 3 that run inside the application.
    'probes' => [
        HeartbeatProbe::class,
        BackupProbe::class,
        QueueProbe::class,
        OutboxProbe::class,
        WebhookProbe::class,
        StalledWorkProbe::class,
        ReconciliationProbe::class,
        ExchangeRateProbe::class,
        SmsBalanceProbe::class,
        DiskProbe::class,
        PerformanceProbe::class,
        MerchantFeedProbe::class,
        LoginBurstProbe::class,
        SearchProbe::class,
        SettingsKeysProbe::class,
        MaintenanceProbe::class,
        DebugModeProbe::class,
        MailDnsProbe::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Mail DNS (M31)
    |--------------------------------------------------------------------------
    | The DKIM selector of the mail provider (empty: DKIM is not checked) and how long a lookup result is kept.
    */

    'dkim_selector' => env('OPS_DKIM_SELECTOR'),
    'mail_dns_cache_hours' => 6,

    /*
    |--------------------------------------------------------------------------
    | Thresholds (Q-116 closed: they live in config, not in settings; ADR 0135)
    |--------------------------------------------------------------------------
    | Every pair is [yellow, red] of monitoring.md section 3: yellow is P3, red carries the metric's severity.
    */

    'thresholds' => [
        'heartbeat_seconds' => [120, 300],
        'queue_wait_minutes' => [5, 15],
        'failed_jobs_hour' => [1, 10],
        'outbox_minutes' => [5, 15],
        'webhook_minutes' => [5, 15],
        'expired_leases' => [1, 5],
        'overdue_reservations' => [1, 5],
        'unknown_payment_minutes' => [30, 120],
        'rehearsal_days' => [31, 45],
        'disk_percent' => [80, 90],
        'query_time_ms' => [500, 2000],
        'deadlocks_hour' => [1, 10],
        'lcp_p75_ms' => [2500, 4000],
        'carrier_errors_hour' => [1, 10],
        'feed_hours' => [26, 50],
        'failed_logins' => [20, 100],
        'maintenance_minutes' => [120, 720],
    ],

    // M13 is red once the daily backup is older than this; M14 once the Drive copy is later than interval plus this.
    'backup_age_red_hours' => 50,
    'drive_red_grace_hours' => 50,

    // M9 allows the minute-by-minute release task this long before a reservation counts as stuck.
    'reservation_grace_minutes' => 5,

    // M16: how long after the daily update time a missing rate is reported.
    'fx_grace_minutes' => 120,

    // M17 levels in SMS credits.
    'sms_balance_warning' => 1000,
    'sms_balance_critical' => 200,

    // M23 needs this many visitor samples before it judges anything.
    'rum_window_days' => 28,
    'rum_minimum_samples' => 50,

    // The window of M26.
    'failed_login_window_minutes' => 15,

    // The same open alert is mailed again at most once in this many minutes (monitoring.md section 5).
    'repeat_after_minutes' => 60,
    'throttle_cache_store' => 'file',
];
