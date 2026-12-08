<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'The Google Drive backup could not be sent',
    ],
    'page' => [
        'heading' => 'Google Drive',
        'status' => 'Status',
        'states' => [
            'disabled' => 'Off',
            'not_configured' => 'Not configured',
            'failed' => 'Last upload failed',
            'ready' => 'Ready',
        ],
        'last_success' => 'Last Successful Upload',
        'file' => 'File',
        'last_attempt' => 'Last Attempt',
        'last_error' => 'Last Error (Technical Message)',
        'next_upload' => 'Next Upload',
        'now' => 'Now',
        'never' => 'Not sent yet',
        'interval' => 'Upload Interval',
        'interval_days' => '{1} :days day|[2,*] :days days',
        'send' => 'Send to Drive Now',
        'confirm' => 'The newest full backup will be sent to Google Drive; if there is no recent full backup, a new one is made first. Continue?',
        'started' => 'The Google Drive upload has been queued.',
        'help' => 'The folder ID and the account key are kept encrypted under Settings > Backup and are not shown here.',
    ],
];
