<?php

declare(strict_types=1);

return [
    'store' => [
        'title' => 'Zahlung melden',
        'file' => 'Überweisungsbeleg',
        'hint' => 'PDF, JPG, PNG oder WebP. Wenn Sie bereits überwiesen haben, laden Sie den Überweisungsbeleg hoch oder klicken Sie einfach auf „Ich habe bezahlt“.',
        'upload' => 'Überweisungsbeleg hochladen',
        'paid' => 'Ich habe bezahlt',
        'under_review' => 'Ihre Zahlung wurde gemeldet. Wir bestätigen Ihre Bestellung, sobald die Überweisung auf unserem Konto eingegangen ist.',
        'rejected' => 'Die Überweisung konnte nicht bestätigt werden. Bitte laden Sie einen neuen Überweisungsbeleg hoch.',
        'too_many' => 'Zu viele Versuche. Bitte versuchen Sie es in Kürze erneut.',
        'refused' => 'Dieser Vorgang ist derzeit nicht möglich. Die Belegdatei konnte nicht gelesen werden, ist zu groß oder die zulässige Anzahl an Belegen ist erreicht.',
    ],
    'admin' => [
        'reused_short' => 'Dieselbe Datei liegt auch bei einer anderen Bestellung',
        'reused_heading' => 'Dieser Beleg wird auch bei einer anderen Bestellung verwendet',
        'reused' => 'Dieselbe Datei ist auch bei diesen Bestellungen hochgeladen: :orders. Prüfen Sie vor der Freigabe die Kontobewegung; eine Überweisung kann zwei Bestellungen bezahlt haben.',
        'receipts_count' => 'Anzahl der Belege',
        'review_overdue' => 'Prüfung überfällig',
        'download' => 'Beleg herunterladen',
        'choose' => 'Beleg',
    ],
];
