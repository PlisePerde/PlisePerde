<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Bestätigen Sie Ihre Datenschutzanfrage',
        'heading' => 'Bestätigen Sie Ihre Anfrage',
        'body' => '{1} Wir haben eine Anfrage zu Ihren personenbezogenen Daten erhalten. Um zu bestätigen, dass sie von Ihnen stammt, klicken Sie innerhalb von :hours Stunde auf die Schaltfläche unten. Wenn Sie die Anfrage nicht gestellt haben, können Sie diese Nachricht ignorieren.|[0,*] Wir haben eine Anfrage zu Ihren personenbezogenen Daten erhalten. Um zu bestätigen, dass sie von Ihnen stammt, klicken Sie innerhalb von :hours Stunden auf die Schaltfläche unten. Wenn Sie die Anfrage nicht gestellt haben, können Sie diese Nachricht ignorieren.',
        'button' => 'Anfrage bestätigen',
        'footer' => 'Versendet im Auftrag von :brand.',
    ],
    'form' => [
        'title' => 'Datenschutzanfrage',
        'intro' => 'Mit diesem Formular nehmen Sie Ihre Rechte nach dem KVKK (türkisches Datenschutzgesetz) wahr. Zur Bestätigung Ihrer Identität senden wir einen Bestätigungslink an Ihre E-Mail-Adresse.',
        'email' => 'E-Mail-Adresse',
        'kind' => 'Art der Anfrage',
        'kinds' => [
            'portability' => 'Ich möchte meine Daten in einem übertragbaren Format erhalten',
            'recipients' => 'Ich möchte wissen, an wen meine Daten weitergegeben wurden',
            'notify_recipients' => 'Die Empfänger meiner Daten sollen über die Berichtigung oder Löschung informiert werden',
            'restriction' => 'Ich möchte die Verarbeitung meiner Daten einschränken lassen',
            'export' => 'Ich möchte eine Kopie meiner Daten',
            'erasure' => 'Ich möchte meine Daten löschen lassen',
            'rectification' => 'Ich möchte meine Daten berichtigen lassen',
            'objection' => 'Ich widerspreche der Verarbeitung meiner Daten',
        ],
        'description' => 'Erläuterung (optional)',
        'submit' => 'Anfrage senden',
        'sent' => 'Ihre Anfrage ist eingegangen. Wir haben einen Bestätigungslink an Ihre E-Mail-Adresse gesendet; sobald Sie ihn anklicken, bearbeiten wir Ihre Anfrage.',
        'too_many' => 'Zu viele Versuche. Bitte versuchen Sie es in Kürze erneut.',
    ],
    'verified' => [
        'title' => 'Bestätigung der Anfrage',
        'ask' => 'Bestätigen Sie, dass diese E-Mail-Adresse Ihnen gehört und Sie diese Anfrage gestellt haben?',
        'button' => 'Ja, ich bestätige',
        'ok' => 'Sie haben Ihre Anfrage bestätigt. Wir antworten Ihnen innerhalb der gesetzlichen Frist.',
        'bad' => 'Dieser Bestätigungslink ist ungültig oder abgelaufen. Bitte stellen Sie Ihre Anfrage erneut.',
    ],
    'staff' => [
        'review_free_text' => '{1} Das gelöschte Konto (:reference) hat :count veröffentlichte Bewertung oder Frage; prüfen Sie den Text auf personenbezogene Daten.|[2,*] Das gelöschte Konto (:reference) hat :count veröffentlichte Bewertungen oder Fragen; prüfen Sie die Texte auf personenbezogene Daten.',
        'due_soon' => '{1} Die Frist einer Datenschutzanfrage läuft in :days Tag ab (Fristende: :date).|[0,*] Die Frist einer Datenschutzanfrage läuft in :days Tagen ab (Fristende: :date).',
        'overdue' => 'Die gesetzliche Antwortfrist einer Datenschutzanfrage ist abgelaufen (Fristende: :date).',
    ],
];
