<?php

declare(strict_types=1);

return [
    'line' => ':subject: :problem — :detail',
    'unreachable_detail' => 'the connection failed',
    'codes' => [
        'missing' => 'no archive',
        'stale' => 'archive too old',
        'size' => 'size deviation',
        'quota' => 'quota',
        'unreachable' => 'destination unreachable',
    ],
    'no_archive' => 'no archive found at this destination',
    'destinations' => [
        'google_drive' => 'Google Drive',
        'local' => 'Local disk',
        's3' => 'Amazon S3 (cloud storage)',
    ],
];
