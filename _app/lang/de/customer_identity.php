<?php

declare(strict_types=1);

return [
    'dealer_prefix_invalid' => 'Das Präfix darf nur die Großbuchstaben A bis Z enthalten.',
    'sms_code_off' => 'Codes per SMS sind derzeit deaktiviert. Geben Sie Ihre E-Mail-Adresse ein.',
    'sign_in_throttled' => 'Zu viele Versuche. Versuchen Sie es in :seconds Sekunden erneut.',
    'reset_throttled' => 'Zu viele Anfragen. Versuchen Sie es in :seconds Sekunden erneut.',
    'password_confirm_blocked' => 'Zu viele falsche Versuche. Versuchen Sie es etwas später erneut.',
    'password_confirm_wrong' => 'Das aktuelle Passwort ist falsch.',
    'phone_not_mobile' => 'Geben Sie eine Mobilnummer ein, die SMS empfangen kann.',
    'profile' => [
        'language' => 'Bevorzugte Sprache',
        'language_help' => 'E-Mails und Dokumente werden in dieser Sprache gesendet.',
        'pending_email' => 'Ihre bisherige Adresse bleibt gültig, bis Sie den an :email gesendeten Code eingeben.',
        'pending_phone' => 'Ihre bisherige Nummer bleibt gültig, bis Sie den an :phone gesendeten Code eingeben.',
        'send_email_code' => 'Code an die neue E-Mail-Adresse senden',
        'confirm_email' => 'Neue E-Mail-Adresse bestätigen',
        'cancel_pending' => 'Ausstehende Änderung verwerfen',
        'pending_cancelled' => 'Die ausstehende Änderung wurde verworfen.',
        'email_code_sent' => 'Ein Bestätigungscode wurde an Ihre neue E-Mail-Adresse gesendet.',
        'email_changed' => 'Ihre E-Mail-Adresse wurde geändert.',
        'phone_waiting' => 'Ihre bisherige Nummer bleibt gültig, bis die neue bestätigt ist.',
        'consent_whatsapp' => 'Ich möchte Angebote und Neuigkeiten per WhatsApp erhalten',
    ],
    'register' => [
        'privacy_notice' => 'Wie Ihre personenbezogenen Daten verarbeitet werden, lesen Sie in: <a href=":url" target="_blank" rel="noopener" class="underline">:name</a>.',
    ],
    'security' => [
        'other_devices' => 'Auf anderen Geräten abmelden',
        'other_devices_help' => 'Alle Sitzungen außer dieser werden beendet. Bestätigen Sie mit Ihrem aktuellen Passwort oder einem per E-Mail gesendeten Code.',
        'send_code' => 'Code per E-Mail senden',
        'code_sent' => 'Ein Code wurde an Ihre E-Mail-Adresse gesendet.',
        'code_failed' => 'Der Code konnte nicht gesendet werden. Versuchen Sie es gleich noch einmal.',
        'code_invalid' => 'Der Code ist falsch oder abgelaufen.',
        'code' => 'E-Mail-Code',
        'other_devices_done' => 'Die Sitzungen auf anderen Geräten wurden beendet.',
    ],
    'reset_link_expired' => 'Der Link zum Zurücksetzen ist abgelaufen oder ungültig. Fordern Sie einen neuen an.',
    'notice' => [
        'button' => 'Kontosicherheit prüfen',
        'password' => [
            'subject' => 'Ihr Passwort wurde geändert',
            'body' => 'Das Passwort Ihres Kontos wurde geändert. Falls Sie das nicht waren, setzen Sie es sofort zurück und kontaktieren Sie uns.',
        ],
        'email' => [
            'subject' => 'Ihre E-Mail-Adresse wurde geändert',
            'body' => 'Die E-Mail-Adresse Ihres Kontos wurde geändert. Falls Sie das nicht waren, kontaktieren Sie uns sofort.',
        ],
        'phone' => [
            'subject' => 'Ihre Telefonnummer wurde geändert',
            'body' => 'Die Telefonnummer Ihres Kontos wurde geändert. Falls Sie das nicht waren, ändern Sie sofort Ihr Passwort und kontaktieren Sie uns.',
        ],
    ],
    'erased' => [
        'subject' => 'Ihr Konto wurde gelöscht',
        'body' => 'Wie gewünscht wurde Ihr Konto gelöscht und Ihre personenbezogenen Daten wurden anonymisiert. Gesetzlich vorgeschriebene Bestell- und Rechnungsunterlagen werden bis zum Ende der Frist aufbewahrt.',
    ],
    'address' => [
        'country' => 'Land',
        'region' => 'Bundesland / Region',
        'city' => 'Stadt',
        'postal_invalid' => 'Die Postleitzahl passt nicht zum Format des gewählten Landes.',
        'service_area' => 'Montage und Aufmaß möglich',
    ],
    'orders' => [
        'status_filter' => 'Status',
    ],
    'returns' => [
        'refund_done' => ':amount (ausgezahlt)',
        'refund_pending' => ':amount (in Bearbeitung)',
        'refund' => 'Rückerstattung',
    ],
    'guest_checkout_disabled' => 'Melden Sie sich an oder registrieren Sie sich, um zu bestellen.',
    'group_changed' => 'Ihre Kundengruppe hat sich geändert; die Preise im Warenkorb wurden aktualisiert. Bitte prüfen Sie die neue Summe.',
];
