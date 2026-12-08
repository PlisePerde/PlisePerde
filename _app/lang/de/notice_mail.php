<?php

declare(strict_types=1);

return [
    'payment_link' => [
        'subject' => 'Zahlungslink für Ihre Bestellung: :number',
        'body' => 'Ihre Bestellung :number wartet auf die Zahlung. Über den folgenden Link bezahlen Sie sicher mit Ihrer Karte. Der Link ist zeitlich begrenzt und nur für Sie bestimmt; bitte geben Sie ihn nicht weiter.',
        'button' => 'Zahlung abschließen',
    ],
    'service_request_status' => [
        'subject' => 'Ihre Serviceanfrage: :status',
        'body' => 'Der Status Ihrer Serviceanfrage lautet jetzt: :status.',
        'button' => 'Anfrage ansehen',
    ],
    'bounced' => ['title' => 'Wir erreichen Ihre E-Mail-Adresse nicht', 'body' => 'Unsere E-Mails konnten nicht zugestellt werden. Aktualisieren Sie Ihre Adresse, damit Bestellnachrichten ankommen.', 'link' => 'Adresse aktualisieren'],
];
