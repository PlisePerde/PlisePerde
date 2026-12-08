<?php

declare(strict_types=1);

return [
    'line' => ':subject: :problem — :detail',
    'unreachable_detail' => 'die Verbindung ist fehlgeschlagen',
    'codes' => [
        'missing' => 'Kein Archiv',
        'stale' => 'Archiv zu alt',
        'size' => 'Größenabweichung',
        'quota' => 'Kontingent',
        'unreachable' => 'Ziel nicht erreichbar',
    ],
    'no_archive' => 'In diesem Ziel wurde kein Archiv gefunden',
    'destinations' => [
        'google_drive' => 'Google Drive',
        'local' => 'Lokaler Datenträger',
        's3' => 'Amazon S3 (Cloud-Speicher)',
    ],
];
