<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Bestätigen Sie Ihre Newsletter-Anmeldung',
        'heading' => 'Bestätigen Sie Ihre E-Mail-Adresse',
        'body' => '{1} Wir haben eine Anmeldung zu unserem Newsletter erhalten. Um zu bestätigen, dass Sie den Newsletter an diese E-Mail-Adresse erhalten möchten, klicken Sie bitte innerhalb von :hours Stunde auf die Schaltfläche unten. Wenn Sie sich nicht angemeldet haben, können Sie diese Nachricht ignorieren.|[0,*] Wir haben eine Anmeldung zu unserem Newsletter erhalten. Um zu bestätigen, dass Sie den Newsletter an diese E-Mail-Adresse erhalten möchten, klicken Sie bitte innerhalb von :hours Stunden auf die Schaltfläche unten. Wenn Sie sich nicht angemeldet haben, können Sie diese Nachricht ignorieren.',
        'button' => 'Anmeldung bestätigen',
        'footer' => 'Versendet im Auftrag von :brand.',
    ],
    'confirm' => [
        'title' => 'Newsletter-Bestätigung',
        'ask' => 'Möchten Sie Angebote und Neuigkeiten per E-Mail erhalten?',
        'button' => 'Ja, bestätigen',
        'done' => 'Vielen Dank, Ihre Newsletter-Anmeldung ist bestätigt.',
        'bad' => 'Dieser Bestätigungslink ist ungültig oder abgelaufen. Bitte melden Sie sich erneut für den Newsletter an.',
    ],
    'form' => [
        'title' => 'Newsletter',
        'intro' => 'Erfahren Sie als Erstes von neuen Produkten und Angeboten.',
        'email' => 'Ihre E-Mail-Adresse',
        'agree' => 'Ich möchte Angebote und Neuigkeiten per E-Mail erhalten',
        'agree_required' => 'Bitte stimmen Sie dem Erhalt von E-Mails zu, um fortzufahren.',
        'notice' => 'Informationen zur Verarbeitung personenbezogener Daten',
        'submit' => 'Anmelden',
        'sent' => 'Ihre Anfrage ist eingegangen. Falls Ihre Adresse noch nicht angemeldet ist, haben wir Ihnen einen Bestätigungslink gesendet; mit einem Klick darauf schließen Sie die Anmeldung ab.',
        'too_many' => 'Zu viele Versuche. Bitte versuchen Sie es in Kürze erneut.',
    ],
];
