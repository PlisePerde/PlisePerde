<?php

declare(strict_types=1);

return [
    'action' => 'Umtauschbestellung anlegen',
    'created' => 'Umtauschbestellung angelegt. Vom Kunden zu zahlende Differenz: :payable. Nicht verbrauchtes Rückgabeguthaben: :excess.',
    'excess_pending_column' => 'Offenes Umtauschguthaben',
    'excess_pending_filter' => 'Nur Umtausch mit offenem Guthaben',
    'lines' => 'Bestellzeilen',
    'add_line' => 'Zeile hinzufügen',
    'variant' => 'Stoff/Variante',
    'width' => 'Breite (cm)',
    'height' => 'Höhe (cm)',
    'options' => 'Optionen',
    'payment_method' => 'Zahlungsart',
    'methods' => [
        'bank_transfer' => 'Überweisung',
        'cash_on_delivery' => 'Nachnahme',
    ],
];
