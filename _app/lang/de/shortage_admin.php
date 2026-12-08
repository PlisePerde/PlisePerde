<?php

declare(strict_types=1);

return [
    'title' => 'Materialengpässe',
    'material' => 'Material',
    'order' => 'Bestellung',
    'quantity' => 'Menge',
    'expected' => 'Erwartetes Datum',
    'lead_days' => 'Lieferzeit (Tage)',
    'status' => 'Status',
    'created' => 'Erstellt',
    'allocate' => 'Aus Bestand decken',
    'allocate_confirm' => 'Dadurch werden alle offenen Fehlmengen dieses Materials der Reihe nach aus dem Bestand gedeckt, nicht nur diese Zeile. Fortfahren?',
    'cancel' => 'Stornieren',
    'allocated' => 'Gedeckte Engpässe: :count',
    'cancelled' => 'Engpass storniert.',
    'not_allowed' => 'Nicht möglich: Der Engpass ist nicht mehr offen.',
    'empty' => 'Keine offenen Materialengpässe',
    'empty_description' => 'Bestellpositionen, die der Bestand nicht deckt, werden hier aufgeführt.',
    'statuses' => [
        'open' => 'Offen',
        'covered' => 'Gedeckt',
        'cancelled' => 'Storniert',
    ],
];
