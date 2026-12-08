<?php

declare(strict_types=1);

return [
    // Accounting exports for a range longer than this many days are built in the queue instead of streamed to the browser.
    'queue_after_days' => 92,

    // The largest settings file, in kilobytes, the settings transfer page accepts (a whole export is far below it).
    'settings_transfer_max_kilobytes' => 1024,

    // Private disk (config/filesystems.php) that holds the finished accounting exports.
    'disk' => 'local',

    // Private disk folder of the finished queued accounting exports; one sub-folder per staff member's public id.
    'directory' => 'exports/accounting',

    // The longest range, in days, the sales report calculates on screen; an older start date is moved up to it.
    'sales_report_max_days' => 366,

    // The worker stops a queued export after this many seconds (below the queue's retry_after, so it never starts twice).
    'job_timeout_seconds' => 900,

    // How long a finished queued export stays downloadable.
    'ttl_hours' => 24,
];
