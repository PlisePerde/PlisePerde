<?php

declare(strict_types=1);

return [
    'line' => ':subject : :problem — :detail',
    'unreachable_detail' => 'la connexion a échoué',
    'codes' => [
        'missing' => 'archive absente',
        'stale' => 'archive trop ancienne',
        'size' => 'écart de taille',
        'quota' => 'quota',
        'unreachable' => 'destination injoignable',
    ],
    'no_archive' => 'aucune archive trouvée dans cette destination',
    'destinations' => [
        'google_drive' => 'Google Drive',
        'local' => 'Disque local',
        's3' => 'Amazon S3 (stockage cloud)',
    ],
];
