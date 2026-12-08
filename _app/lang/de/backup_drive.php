<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'Die Google-Drive-Sicherung konnte nicht gesendet werden',
    ],
    'page' => [
        'heading' => 'Google Drive',
        'status' => 'Status',
        'states' => [
            'disabled' => 'Aus',
            'not_configured' => 'Nicht eingerichtet',
            'failed' => 'Letzter Upload fehlgeschlagen',
            'ready' => 'Bereit',
        ],
        'last_success' => 'Letzter erfolgreicher Upload',
        'file' => 'Datei',
        'last_attempt' => 'Letzter Versuch',
        'last_error' => 'Letzter Fehler (technische Meldung)',
        'next_upload' => 'Nächster Upload',
        'now' => 'Jetzt',
        'never' => 'Noch nicht gesendet',
        'interval' => 'Upload-Intervall',
        'interval_days' => '{1} :days Tag|[2,*] :days Tage',
        'send' => 'Jetzt an Drive senden',
        'confirm' => 'Die neueste Vollsicherung wird an Google Drive gesendet; gibt es keine aktuelle Vollsicherung, wird zuerst eine neue erstellt. Fortfahren?',
        'started' => 'Der Google-Drive-Upload wurde in die Warteschlange gestellt.',
        'help' => 'Ordner-ID und Kontoschlüssel werden unter Einstellungen > Sicherung verschlüsselt gespeichert und hier nicht angezeigt.',
    ],
];
