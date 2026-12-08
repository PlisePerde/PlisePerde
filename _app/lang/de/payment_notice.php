<?php

declare(strict_types=1);

return [
    'greeting' => 'Guten Tag,',
    'view_order' => 'Bestellung ansehen',
    'payment_failed' => [
        'subject' => 'Die Zahlung zur Bestellung :number konnte nicht abgeschlossen werden',
        'body' => 'Die geprüfte Zahlung zur Bestellung :number wurde nicht abgeschlossen und Ihrer Karte wurde nichts belastet. Sie können es auf der Bestellseite erneut versuchen.',
    ],
    'cash_on_delivery' => [
        'subject' => 'Ihre Bestellung :number ist eingegangen; die Nachnahme wartet auf Bestätigung',
        'body' => 'Ihre Bestellung :number ist eingegangen. Unser Team bestätigt sie innerhalb von :hours Stunden; danach wird sie vorbereitet und Sie zahlen bei der Lieferung. Sie müssen jetzt nichts bezahlen. Den Fortschritt sehen Sie auf der Bestellseite.',
    ],
    'transfer_rejected' => [
        'subject' => 'Die Überweisung zur Bestellung :number konnte nicht bestätigt werden',
        'body' => 'Ihre Zahlung zur Bestellung :number konnte nicht bestätigt werden. Auf der Bestellseite können Sie einen neuen Beleg hochladen.',
        'short_body' => 'Zur Bestellung :number fehlen :amount. Bitte überweisen Sie den Restbetrag auf dasselbe Konto und laden Sie den Beleg auf der Bestellseite hoch.',
    ],
    'delivery_date' => [
        'subject' => 'Der Liefertermin der Bestellung :number hat sich geändert',
        'body' => 'Der späteste Liefertermin der Bestellung :number ist jetzt der :new statt der :old.',
        'reason' => 'Grund: :reason',
    ],
];
