<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'Backup failed: :type',
        'unhealthy' => 'The backup health check found problems',
    ],
    'page' => [
        'title' => 'Backups',
        'type' => 'Type',
        'types' => [
            'db' => 'Database',
            'files' => 'Files',
            'full' => 'Full',
        ],
        'last_backup' => 'Latest Backup',
        'age_hours' => 'Age (hours)',
        'size' => 'Size',
        'destination' => 'Destination',
        'status' => 'Status',
        'healthy' => 'Healthy',
        'problem' => 'Problem',
        'none' => 'No backup',
        'issues' => 'Problems',
        'warnings' => 'Warnings',
        'run' => 'Back Up Now: :type',
        'confirm' => 'This backup will be queued. Continue?',
        'started' => 'The backup has been queued.',
        'password_missing' => 'The backup archive password is not set and unencrypted backups are refused. Set a password under Settings > Backup first.',
        'help' => 'Archives are encrypted and cannot be downloaded from the panel; restoring is done from the command line.',
    ],
    'health' => [
        'offsite_missing' => 'Only the local destination is configured; an offsite destination is required.',
        'restore_stale' => 'No successful restore rehearsal in the last :days days.',
        'drive_off' => 'The Google Drive copy is switched off (Settings > Backup).',
        'drive_unconfigured' => 'The Google Drive copy is not configured: enter the folder ID and the account key under Settings > Backup.',
        'drive_last_upload' => 'last upload :at',
        'drive_no_upload' => 'no upload yet',
        'stale' => 'newest archive is :hours h old (limit :limit h)',
        'size' => 'newest archive deviates :deviation% from the recent average',
        'quota' => 'archives use :percent% of the quota',
    ],
];
