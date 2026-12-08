<?php

declare(strict_types=1);

return [
    'line' => ':subject: :problem — :detail',
    'unreachable_detail' => 'de verbinding is mislukt',
    'codes' => [
        'missing' => 'geen archief',
        'stale' => 'archief te oud',
        'size' => 'grootteafwijking',
        'quota' => 'quotum',
        'unreachable' => 'bestemming onbereikbaar',
    ],
    'no_archive' => 'geen archief gevonden op deze bestemming',
    'destinations' => [
        'google_drive' => 'Google Drive',
        'local' => 'Lokale schijf',
        's3' => 'Amazon S3 (cloudopslag)',
    ],
];
