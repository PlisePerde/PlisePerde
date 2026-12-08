<?php

declare(strict_types=1);

return [
    'title' => [
        'received' => 'Bestellung eingegangen',
        'payment_incomplete' => 'Zahlung nicht abgeschlossen',
        'awaiting_payment' => 'Bestellung eingegangen',
        'awaiting_cod' => 'Bestellung eingegangen',
        'preparing' => 'Ihre Bestellung wird vorbereitet',
        'shipped' => 'Ihre Bestellung ist unterwegs',
        'delivered' => 'Ihre Bestellung wurde zugestellt',
        'expired' => 'Bestellung abgelaufen',
        'cancelled' => 'Bestellung storniert',
    ],
    'lead' => [
        'awaiting_cod' => 'Wir bestätigen Ihre Bestellung innerhalb von :hours Stunden; danach wird sie vorbereitet und Sie zahlen bei der Lieferung. Sie müssen jetzt nichts bezahlen. Die Bestätigung erhalten Sie auch per E-Mail.',
        'payment_incomplete' => 'Ihre Kartenzahlung wurde nicht abgeschlossen, daher ist die Bestellung noch nicht bestätigt. Versuchen Sie es mit der Schaltfläche unten erneut.',
        'expired' => 'Die Zahlung ist nicht rechtzeitig eingegangen, daher wurde die Bestellung automatisch storniert. Sie können mit denselben Maßen erneut bestellen.',
    ],
    'reason' => [
        'cod_refused' => 'Die Nachnahmesendung wurde nicht angenommen.',
        'customer_cancelled' => 'Die Bestellung wurde auf Ihren Wunsch storniert.',
        'customer_request_approved' => 'Ihre Stornierungsanfrage wurde genehmigt.',
        'consent_withdrawn' => 'Die Bestellung wurde storniert, weil eine erforderliche Einwilligung widerrufen wurde.',
        'stock_issue' => 'Die Bestellung wurde storniert, weil ein Artikel nicht verfügbar ist.',
        'other' => 'Unser Team hat die Bestellung storniert. Bitte kontaktieren Sie uns für Einzelheiten.',
    ],
    'retry' => 'Andere Karte verwenden',
    'bank' => 'Überweisung per WhatsApp anfragen',
    'whatsapp' => 'Schreiben Sie uns per WhatsApp',
    'link_expired' => 'Dieser Bestelllink ist abgelaufen. Fordern Sie mit Bestellnummer und E-Mail-Adresse einen neuen an.',
    'packages' => 'In diesem Paket',
];
