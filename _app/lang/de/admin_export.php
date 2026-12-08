<?php

declare(strict_types=1);

return [
    'password' => 'Ihr Passwort',
    'password_help' => 'Dieser Export enthält personenbezogene oder sensible Daten; geben Sie zum Fortfahren Ihr Passwort ein.',
    'ready' => 'Export fertig: :file. Auf der Seite Buchhaltungsexport herunterladen.',
    'failed' => 'Der Export konnte nicht erstellt werden: :file. Bitte versuchen Sie es mit einem kürzeren Zeitraum erneut.',
    'queued' => 'Der Zeitraum ist lang, die Datei wird im Hintergrund erstellt; Sie werden benachrichtigt.',
    'ready_files' => 'Fertige Dateien',
    'download_file' => 'Herunterladen',
    'expires' => 'Download bis',
    'refund_excess' => 'Ungenutztes Guthaben auf Karte erstatten',
    'excess_refunded' => 'Das ungenutzte Guthaben wurde auf die Karte erstattet.',
    'sheet_headers' => [
        'bulk_price' => [
            'target_type' => 'Zieltyp',
            'target_id' => 'Ziel-Nr.',
            'product' => 'Produkt',
            'item' => 'Position',
            'current_price' => 'Aktueller Preis',
            'new_price' => 'Neuer Preis',
        ],
        'materials' => [
            'code' => 'Materialcode',
            'name' => 'Materialname',
            'kind' => 'Art',
            'unit' => 'Einheit',
            'waste_percent' => 'Verschnittanteil',
        ],
    ],
];
