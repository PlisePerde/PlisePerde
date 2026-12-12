<?php

declare(strict_types=1);

return [
    '401' => [
        'title' => 'Bitte melden Sie sich an',
        'description' => 'Melden Sie sich an, um diese Seite zu sehen.',
    ],
    '403' => [
        'title' => 'Kein Zugriff auf diese Seite',
        'description' => 'Bitte prüfen Sie, ob Sie mit dem richtigen Konto angemeldet sind.',
    ],
    '404' => [
        'title' => 'Seite nicht gefunden',
        'description' => 'Die gesuchte Seite wurde möglicherweise verschoben oder entfernt.',
    ],
    '410' => [
        'title' => 'Dieser Inhalt ist nicht mehr verfügbar',
        'description' => 'Sehen Sie sich gern ähnliche Produkte an.',
    ],
    '419' => [
        'title' => 'Ihre Sitzung ist abgelaufen',
        'description' => 'Bitte laden Sie die Seite zu Ihrer Sicherheit neu und versuchen Sie es erneut.',
    ],
    '400' => [
        'title' => 'Ungültige Anfrage',
        'description' => 'Wir konnten Ihre Anfrage nicht verstehen. Prüfen Sie die Adresse und versuchen Sie es erneut.',
    ],
    '405' => [
        'title' => 'Diese Aktion ist nicht erlaubt',
        'description' => 'Diese Adresse kann so nicht geöffnet werden. Sie können auf der Startseite weitermachen.',
    ],
    '408' => [
        'title' => 'Zeitüberschreitung der Anfrage',
        'description' => 'Ihre Anfrage konnte nicht rechtzeitig abgeschlossen werden. Bitte versuchen Sie es erneut.',
    ],
    '413' => [
        'title' => 'Die gesendeten Daten sind zu groß',
        'description' => 'Ihre Daten überschreiten die erlaubte Größe. Versuchen Sie es mit einer kleineren Datei erneut.',
    ],
    '414' => [
        'title' => 'Die Adresse ist zu lang',
        'description' => 'Die Adresse, die Sie öffnen wollten, ist zu lang. Versuchen Sie es mit einer kürzeren Adresse.',
    ],
    '422' => [
        'title' => 'Die Anfrage konnte nicht abgeschlossen werden',
        'description' => 'Wir konnten Ihre Angaben nicht verarbeiten. Prüfen Sie sie und versuchen Sie es erneut.',
    ],
    '429' => [
        'title' => 'Zu viele Versuche',
        'description' => 'Bitte versuchen Sie es in :wait erneut.',
    ],
    '500' => [
        'title' => 'Ein unerwarteter Fehler ist aufgetreten',
        'description' => 'Wir haben das Problem erfasst. Fehlercode für den Support: :reference',
    ],
    '503' => [
        'title' => 'Wir führen gerade kurze Wartungsarbeiten durch',
        'description' => 'Wir sind in Kürze wieder für Sie da.',
    ],
    'label' => 'Fehler :code',
    'unavailable' => [
        'title' => 'Dieser Inhalt ist in dieser Sprache nicht verfügbar',
        'description' => 'Sie können ihn in den folgenden Sprachen lesen.',
    ],
    'not_found' => [
        'search_title' => 'Wir helfen beim Finden',
        'search_hint' => 'Geben Sie ein Produkt, eine Kategorie oder einen Seitennamen ein, und wir zeigen die passendsten Treffer.',
        'popular' => 'Häufig gesucht',
        'similar' => 'Haben Sie das gesucht?',
        'categories' => 'Kategorien durchstöbern',
        'help' => 'Wir helfen Ihnen gern',
        'measure' => ['title' => 'Maße eingeben', 'text' => 'Geben Sie Ihr Maß ein und sehen Sie den Preis sofort.'],
        'showroom' => ['title' => 'Showroom-Termin', 'text' => 'Vereinbaren Sie einen Termin, um die Stoffe vor Ort zu sehen.'],
        'whatsapp' => ['title' => 'Schreiben Sie uns per WhatsApp', 'text' => 'Stellen Sie Ihre Frage, wir antworten umgehend.'],
    ],
    'actions' => [
        'home' => 'Startseite',
        'admin_home' => 'Zurück zum Verwaltungsbereich',
        'retry' => 'Erneut versuchen',
        'refresh' => 'Seite neu laden',
        'sign_in' => 'Anmelden',
        'call' => 'Anrufen',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-Mail senden',
        'return_at' => 'Voraussichtlich zurück: :time',
    ],
];
