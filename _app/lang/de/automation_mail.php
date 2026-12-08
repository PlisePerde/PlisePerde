<?php

declare(strict_types=1);

return [
    'bank_transfer_reminder' => [
        'subject' => 'Wir warten auf Ihre Überweisung, Bestellung :number',
        'heading' => 'Wir warten auf Ihre Überweisung',
        'body' => 'Ihre Überweisung für die Bestellung :number ist noch nicht bei uns eingegangen. Damit Ihre Bestellung reserviert bleibt, überweisen Sie den Betrag bitte bis zum angegebenen Zahlungstermin.',
        'note' => 'Falls Sie bereits überwiesen haben, betrachten Sie diese Nachricht bitte als gegenstandslos; sobald die Zahlung auf unserem Konto eingegangen ist, geht Ihre Bestellung in die Fertigung.',
    ],
    'payment_confirmed' => [
        'subject' => 'Ihre Zahlung ist bestätigt, Bestellung :number',
        'heading' => 'Ihre Zahlung ist bestätigt',
        'body' => 'Ihre Zahlung über :amount für die Bestellung :number ist bestätigt. Ihre Bestellung ist nun zur Bearbeitung eingeplant.',
    ],
];
