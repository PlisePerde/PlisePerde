<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Recurring operations work (T-5.1.01, T-5.2.01, T-5.3.01, T-5.4.01, T-5.5.01, T-5.6.01, ADR-0062)
|--------------------------------------------------------------------------
| Each task has a cadence in days and the runbook that says how it is done. `ops:periodic-due` lists what is overdue (and the
| scheduler logs it daily); `ops:periodic-done {task}` records that it was done. A task whose last entry carries `valid_until`
| (the Filament update entitlement) is due `warn_before_days` before that date instead of by cadence.
*/

return [
    'warn_before_days' => 60,
    'log_file' => 'ops/periodic-tasks.jsonl',

    'tasks' => [
        'monthly_report' => ['interval_days' => 31, 'runbook' => 'docs/10-operations/periodic-operations.md#aylik-olcum-raporu', 'recorded_by' => 'reports:monthly'],
        'performance_review' => ['interval_days' => 92, 'runbook' => 'docs/10-operations/periodic-operations.md#performans-incelemesi'],
        'security_scan' => ['interval_days' => 92, 'runbook' => 'docs/10-operations/periodic-operations.md#uc-aylik-guvenlik-taramasi'],
        'dependency_update' => ['interval_days' => 31, 'runbook' => 'docs/10-operations/periodic-operations.md#bagimlilik-guncellemeleri'],
        'filament_entitlement' => ['interval_days' => 365, 'runbook' => 'docs/10-operations/periodic-operations.md#filament-guncelleme-hakki', 'needs_valid_until' => true],
        'content_seo_review' => ['interval_days' => 31, 'runbook' => 'docs/10-operations/periodic-operations.md#icerik-ve-seo-incelemesi'],
        'server_restore_drill' => ['interval_days' => 92, 'runbook' => 'docs/10-operations/backups-restore.md#8-geri-yükleme-provası-staging'],
        'brand_migration_drill' => ['interval_days' => 365, 'runbook' => 'docs/10-operations/brand-migration.md'],
    ],
];
