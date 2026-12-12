<?php

declare(strict_types=1);

// Notifications of the store app (spec 092): a title and one line per message; the sender fills in :number and the other values.
return [
    'order_received' => ['title' => 'Bestellung eingegangen', 'body' => 'Ihre Bestellung :number ist bei uns eingegangen.'],
    'order_shipped' => ['title' => 'Ihre Bestellung ist unterwegs', 'body' => 'Ihre Bestellung :number wurde versandt.'],
    'order_cancelled' => ['title' => 'Bestellung storniert', 'body' => 'Ihre Bestellung :number wurde storniert.'],
    'order_in_production' => ['title' => 'Ihre Bestellung ist in Fertigung', 'body' => 'Ihre Bestellung :number wird jetzt gefertigt.'],
    'bank_transfer_instructions' => ['title' => 'Überweisung erwartet', 'body' => 'Für Ihre Bestellung :number erwarten wir eine Überweisung über :amount. Einzelheiten finden Sie in der Bestellung.'],
    'bank_transfer_expired' => ['title' => 'Zahlungsfrist abgelaufen', 'body' => 'Ihre Bestellung :number wurde storniert, weil die Zahlungsfrist abgelaufen ist.'],
    'payment_failed' => ['title' => 'Zahlung fehlgeschlagen', 'body' => 'Die Zahlung für Ihre Bestellung :number konnte nicht abgebucht werden. Sie können es erneut versuchen.'],
    'delivery_date_changed' => ['title' => 'Liefertermin aktualisiert', 'body' => 'Der Liefertermin Ihrer Bestellung :number ist jetzt der :date.'],
    'return_status' => ['title' => 'Ihre Rücksendeanfrage', 'body' => 'Rücksendeanfrage zu Bestellung :number: :status.'],
];
