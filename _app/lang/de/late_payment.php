<?php

declare(strict_types=1);

return [
    'alert' => [
        'succeeded' => 'Die Zahlung über :amount für Bestellung :order wurde erstattet.',
        'unknown' => 'Die Erstattung der Zahlung über :amount für Bestellung :order wurde gestartet; das Ergebnis steht noch aus.',
        'failed' => 'Die Zahlung über :amount für Bestellung :order konnte nicht erstattet werden. Eine manuelle Erstattung ist nötig.',
        'manual' => 'Die Zahlung über :amount für Bestellung :order kann nicht automatisch erstattet werden. Eine manuelle Erstattung ist nötig.',
    ],
    'cause' => [
        'order_closed' => 'Die Zahlung ging ein, nachdem die Bestellung storniert wurde oder die Zahlungsfrist abgelaufen war. Der Bestellstatus wurde nicht geändert.',
        'already_paid' => 'Die Bestellung war bereits bezahlt; dies ist ein zweiter Zahlungseingang. Der Bestellstatus wurde nicht geändert.',
        'amount_mismatch' => 'Der eingegangene Betrag weicht von der Bestellsumme ab. Die Bestellung wartet weiterhin auf Zahlung.',
    ],
];
