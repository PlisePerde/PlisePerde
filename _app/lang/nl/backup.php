<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'Back-up mislukt: :type',
        'unhealthy' => 'De back-upcontrole heeft problemen gevonden',
    ],
    'page' => [
        'title' => 'Back-ups',
        'type' => 'Type',
        'types' => [
            'db' => 'Database',
            'files' => 'Bestanden',
            'full' => 'Volledig',
        ],
        'last_backup' => 'Laatste back-up',
        'age_hours' => 'Ouderdom (uren)',
        'size' => 'Grootte',
        'destination' => 'Bestemming',
        'status' => 'Status',
        'healthy' => 'In orde',
        'problem' => 'Probleem',
        'none' => 'Geen back-up',
        'issues' => 'Problemen',
        'warnings' => 'Waarschuwingen',
        'run' => 'Nu back-uppen: :type',
        'confirm' => 'Deze back-up wordt in de wachtrij gezet. Doorgaan?',
        'started' => 'De back-up is in de wachtrij gezet.',
        'password_missing' => 'Het wachtwoord voor het back-uparchief is niet ingesteld en onversleutelde back-ups worden geweigerd. Stel eerst een wachtwoord in via Instellingen > Back-up.',
        'help' => 'Archieven zijn versleuteld en kunnen niet via de beheeromgeving worden gedownload; herstellen gebeurt via de opdrachtregel.',
    ],
    'health' => [
        'offsite_missing' => 'Alleen de lokale bestemming is ingesteld; een externe bestemming is vereist.',
        'restore_stale' => 'Geen geslaagde herstelproef in de afgelopen :days dagen.',
        'drive_off' => 'De Google Drive-kopie staat uit (Instellingen > Back-up).',
        'drive_unconfigured' => 'De Google Drive-kopie is niet ingesteld: vul de map-ID en de accountsleutel in onder Instellingen > Back-up.',
        'drive_last_upload' => 'laatste upload :at',
        'drive_no_upload' => 'nog geen upload',
        'stale' => 'het nieuwste archief is :hours uur oud (limiet :limit uur)',
        'size' => 'het nieuwste archief wijkt :deviation% af van het recente gemiddelde',
        'quota' => 'de archieven gebruiken :percent% van het quotum',
    ],
];
