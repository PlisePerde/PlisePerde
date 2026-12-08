<?php

declare(strict_types=1);

return [
    'open' => 'Details ansehen',
    'sample_reason' => 'Die Stofflieferung verzögert sich.',
    'footer' => ':brand · Diese Nachricht betrifft Ihre Anfrage oder Bestellung.',
    'cannot_fulfil' => [
        'subject' => 'Ihre Bestellung kann nicht ausgeführt werden, :number',
        'heading' => 'Ihre Bestellung kann nicht ausgeführt werden',
        'body' => 'Die Bestellung :number können wir nicht ausführen. Grund: :reason Ihre Zahlungen werden innerhalb von :days Tagen ab dieser Mitteilung erstattet.',
    ],
    'privacy_request_rejected' => [
        'subject' => 'Zu Ihrem Antrag zu personenbezogenen Daten',
        'heading' => 'Ihr Antrag konnte nicht bearbeitet werden',
        'body' => 'Da wir nicht bestätigen konnten, dass der Antrag von Ihnen stammt, wurden keine Daten weitergegeben und nichts geändert. Grund: :reason Sie können erneut einen Antrag stellen und Ihre Identität bestätigen.',
    ],
    'privacy_request_answered' => [
        'subject' => 'Ihre Datenschutzanfrage wurde beantwortet',
        'heading' => 'Ihre Anfrage ist abgeschlossen',
        'body' => 'Anfragenummer: :number. Unsere Antwort: :answer',
    ],
    'privacy_request_refused' => [
        'subject' => 'Zu Ihrer Datenschutzanfrage',
        'heading' => 'Ihre Anfrage wurde abgelehnt',
        'body' => 'Anfragenummer: :number. Unsere begründete Antwort: :answer',
    ],
    'erasure_waiting' => [
        'subject' => 'Ihr Löschantrag ist eingegangen',
        'heading' => 'Die Löschung Ihres Kontos steht noch aus',
        'body' => 'Ihr Konto kann noch nicht gelöscht werden, weil eine Bestellung, eine Rückgabe- oder Serviceanfrage oder eine Erstattung offen ist. Ihr Antrag ist erfasst; sobald diese abgeschlossen sind, wird das Konto gelöscht und Sie werden informiert.',
    ],
];
