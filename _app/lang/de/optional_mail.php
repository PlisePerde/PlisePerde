<?php

declare(strict_types=1);

// Optional customer mails: installation completed (CK-028), packed, partial shipment, newsletter welcome.
return [
    'installation' => [
        'subject' => 'Ihre Montage ist abgeschlossen',
        'heading' => 'Ihre Montage ist abgeschlossen',
        'body' => 'Unser Montageteam hat die Arbeiten beendet. Das Übergabeprotokoll erhalten Sie separat per E-Mail; bei Fragen antworten Sie einfach auf diese Nachricht.',
        'satisfaction' => 'Wenn Sie uns Ihre Erfahrung mitteilen, helfen Sie uns, unseren Service zu verbessern.',
        'action' => 'Feedback Geben',
        'footer' => ':brand · Diese Nachricht informiert Sie über Ihren abgeschlossenen Montagetermin.',
    ],
    'packed' => [
        'subject' => 'Ihre Bestellung ist bereit: :number',
        'heading' => 'Ihre Bestellung wurde verpackt',
        'body' => 'Ihre Bestellung (:number) wurde verpackt und ist versandbereit. Sobald sie an den Paketdienst übergeben ist, informieren wir Sie erneut mit den Sendungsdaten.',
    ],
    'partial' => [
        'subject' => 'Ein Teil Ihrer Bestellung ist unterwegs: :number',
        'heading' => 'Ein Teil Ihrer Bestellung wurde versandt',
        'body' => 'Ein Teil Ihrer Bestellung (:number) wurde mit der Sendungsnummer :tracking an den Paketdienst übergeben. Die übrigen Artikel werden separat versandt; über jede Sendung informieren wir Sie gesondert.',
    ],
    'newsletter_welcome' => [
        'subject' => 'Willkommen bei unserem Newsletter',
        'heading' => 'Willkommen bei unserem Newsletter',
        'body' => 'Vielen Dank für Ihre Anmeldung. Sie erfahren künftig von neuen Produkten und Angeboten. Sie können sich jederzeit abmelden.',
        'unsubscribe' => 'Abmelden',
        'footer' => ':brand · Sie erhalten diese Werbenachricht mit Ihrer Einwilligung.',
    ],
];
