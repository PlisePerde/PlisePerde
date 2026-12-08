<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'De Google Drive-back-up kon niet worden verzonden',
    ],
    'page' => [
        'heading' => 'Google Drive',
        'status' => 'Status',
        'states' => [
            'disabled' => 'Uit',
            'not_configured' => 'Niet ingesteld',
            'failed' => 'Laatste upload mislukt',
            'ready' => 'Gereed',
        ],
        'last_success' => 'Laatste geslaagde upload',
        'file' => 'Bestand',
        'last_attempt' => 'Laatste poging',
        'last_error' => 'Laatste fout (technische melding)',
        'next_upload' => 'Volgende upload',
        'now' => 'Nu',
        'never' => 'Nog niet verzonden',
        'interval' => 'Uploadinterval',
        'interval_days' => '{1} :days dag|[2,*] :days dagen',
        'send' => 'Nu naar Drive verzenden',
        'confirm' => 'De nieuwste volledige back-up wordt naar Google Drive verzonden; is er geen recente volledige back-up, dan wordt eerst een nieuwe gemaakt. Doorgaan?',
        'started' => 'De upload naar Google Drive is in de wachtrij geplaatst.',
        'help' => 'De map-ID en de accountsleutel worden versleuteld bewaard onder Instellingen > Back-up en worden hier niet getoond.',
    ],
];
