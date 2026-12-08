<?php

declare(strict_types=1);

return [
    'related' => [
        'title' => 'Verknüpfte Datensätze',
        'none' => 'Kein verknüpfter Datensatz.',
        'kind' => 'Art',
        'number' => 'Nummer',
        'invoice' => 'Rechnung',
        'shipment' => 'Sendung',
        'production' => 'Fertigungsauftrag',
        'appointment' => 'Termin',
        'return' => 'Rücksendeanfrage',
        'service' => 'Serviceanfrage',
        'message' => 'Gesendete Nachricht',
    ],
    'references' => [
        'action' => 'Anbieterreferenzen',
        'payment_id' => 'Zahlungs-ID des Anbieters',
        'conversation_key' => 'Konversationsschlüssel',
        'status' => 'Status des Versuchs',
        'at' => 'Zeitpunkt',
    ],
    'attempt_statuses' => [
        'pending' => 'Ausstehend',
        'requires_action' => 'Wartet auf den Kunden',
        'processing' => 'In Bearbeitung',
        'succeeded' => 'Erfolgreich',
        'failed' => 'Fehlgeschlagen',
        'unknown' => 'Ergebnis unbekannt',
        'cancelled' => 'Storniert',
        'expired' => 'Abgelaufen',
    ],
    'methods' => [
        'iyzico' => 'Karte (iyzico)',
        'paytr' => 'Karte (PayTR)',
        'bank_transfer' => 'Überweisung',
        'cash_on_delivery' => 'Nachnahme',
    ],
    'title' => 'Zahlungen',
    'none' => 'Kein Zahlungsversuch.',
    'method' => 'Zahlungsart',
    'due' => 'Zahlungsfrist',
    'transfer_notice' => 'Überweisungsmeldung',
];
