<?php

declare(strict_types=1);

// Statusfelder, Bildersatz, Wiederholungsblock und asynchroner Bereich.
return [
    'variants' => [
        'empty' => ['title' => 'Noch nichts vorhanden', 'message' => 'Sobald es etwas anzuzeigen gibt, erscheint es hier.'],
        'no_results' => ['title' => 'Keine Ergebnisse gefunden', 'message' => 'Versuchen Sie einen anderen Suchbegriff oder entfernen Sie einige Filter.'],
        'error' => ['title' => 'Etwas ist schiefgelaufen', 'message' => 'Wir konnten Ihre Anfrage nicht abschließen. Bitte versuchen Sie es erneut.'],
        'offline' => ['title' => 'Sie sind offline', 'message' => 'Prüfen Sie Ihre Internetverbindung und versuchen Sie es erneut.'],
        'maintenance' => ['title' => 'Wir führen Wartungsarbeiten durch', 'message' => 'Der Shop wird aktualisiert und ist in Kürze wieder erreichbar.'],
        'forbidden' => ['title' => 'Kein Zugriff', 'message' => 'Mit Ihrem Konto lässt sich diese Seite nicht öffnen. Melden Sie sich mit einem anderen Konto an oder kontaktieren Sie uns.'],
        'session_expired' => ['title' => 'Ihre Sitzung ist abgelaufen', 'message' => 'Zu Ihrer Sicherheit wurden Sie abgemeldet. Melden Sie sich erneut an, um fortzufahren.'],
        'not_found' => ['title' => 'Seite nicht gefunden', 'message' => 'Die Seite wurde möglicherweise verschoben oder die Adresse enthält einen Tippfehler.'],
        'partial_failure' => ['title' => 'Ein Teil der Seite konnte nicht geladen werden', 'message' => 'Der Rest der Seite funktioniert. Versuchen Sie, diesen Teil erneut zu laden.'],
        'rate_limited' => ['title' => 'Zu viele Versuche', 'message' => 'Bitte warten Sie einen Moment, bevor Sie es erneut versuchen.'],
    ],
    'retry' => 'Erneut versuchen',
    'retrying' => 'Neuer Versuch läuft',
    'report' => 'Problem melden',
    'image' => ['unavailable' => 'Bild nicht verfügbar', 'reload' => 'Bild neu laden'],
    'async' => ['loading' => 'Wird geladen'],
    'retry_block' => ['message' => 'Dieser Bereich konnte nicht geladen werden.'],
];
