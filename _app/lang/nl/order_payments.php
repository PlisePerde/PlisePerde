<?php

declare(strict_types=1);

return [
    'related' => [
        'title' => 'Gekoppelde records',
        'none' => 'Geen gekoppeld record.',
        'kind' => 'Soort',
        'number' => 'Nummer',
        'invoice' => 'Factuur',
        'shipment' => 'Zending',
        'production' => 'Productieorder',
        'appointment' => 'Afspraak',
        'return' => 'Retouraanvraag',
        'service' => 'Serviceaanvraag',
        'message' => 'Verzonden bericht',
    ],
    'references' => [
        'action' => 'Referenties van de provider',
        'payment_id' => 'Betalings-ID van de provider',
        'conversation_key' => 'Conversatiesleutel',
        'status' => 'Status van de poging',
        'at' => 'Tijdstip',
    ],
    'attempt_statuses' => [
        'pending' => 'In afwachting',
        'requires_action' => 'Wacht op de klant',
        'processing' => 'In verwerking',
        'succeeded' => 'Geslaagd',
        'failed' => 'Mislukt',
        'unknown' => 'Resultaat onbekend',
        'cancelled' => 'Geannuleerd',
        'expired' => 'Verlopen',
    ],
    'methods' => [
        'iyzico' => 'Kaart (iyzico)',
        'paytr' => 'Kaart (PayTR)',
        'bank_transfer' => 'Bankoverschrijving',
        'cash_on_delivery' => 'Rembours',
    ],
    'title' => 'Betalingen',
    'none' => 'Geen betaalpoging.',
    'method' => 'Betaalmethode',
    'due' => 'Betaaltermijn',
    'transfer_notice' => 'Overboekingsmelding',
];
