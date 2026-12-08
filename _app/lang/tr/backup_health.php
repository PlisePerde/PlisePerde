<?php

declare(strict_types=1);

return [
    'line' => ':subject: :problem — :detail',
    'unreachable_detail' => 'bağlantı kurulamadı',
    'codes' => [
        'missing' => 'arşiv yok',
        'stale' => 'arşiv eski',
        'size' => 'boyut sapması',
        'quota' => 'kota',
        'unreachable' => 'hedefe ulaşılamadı',
    ],
    'no_archive' => 'bu hedefte arşiv bulunamadı',
    'destinations' => [
        'google_drive' => 'Google Drive',
        'local' => 'Yerel Disk',
        's3' => 'Amazon S3',
    ],
];
