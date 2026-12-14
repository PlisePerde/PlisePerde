<?php

declare(strict_types=1);

/*
| Texts of the Markdown mirrors of the public utility pages (cart, search, sign-in …): id => title and lines; the first line is the
| purpose, the rest are what the visitor can do. Nothing here is per-visitor data (AI-04, AI-08).
*/
return [
    'cart' => [
        'title' => 'Warenkorb',
        'lines' => [
            'Der Warenkorb fasst die Produkte mit ihren Maßen vor der Bestellung zusammen. Der Inhalt ist nur für den Besucher sichtbar und wird in diesem Spiegel nicht gezeigt.',
            'Sehen Sie Maß, Menge und Preis jedes Produkts.',
            'Ändern Sie die Menge oder entfernen Sie ein Produkt.',
            'Gehen Sie zur Kasse, wenn Sie bereit sind.',
        ],
    ],
    'checkout' => [
        'title' => 'Kasse',
        'lines' => [
            'An der Kasse wird der Warenkorb zur Bestellung. Sie können auch als Gast ohne Konto bestellen; persönliche Angaben erscheinen nur in der eigenen Sitzung des Besuchers.',
            'Geben Sie Kontaktdaten und Lieferadresse ein.',
            'Geben Sie die Rechnungsdaten ein und wählen Sie die Zahlungsart.',
            'Bestätigen Sie die rechtlichen Hinweise und schließen Sie die Bestellung ab.',
        ],
    ],
    'compare' => [
        'title' => 'Produktvergleich',
        'lines' => [
            'Der Vergleich zeigt die gewählten Produkte Merkmal für Merkmal nebeneinander. Die Auswahl ist nur für den Besucher sichtbar.',
            'Fügen Sie Produkte über die Vergleichsschaltfläche auf Produkt- und Kategorieseiten hinzu.',
            'Prüfen Sie die Unterschiede bei Preis, Stoff und Eigenschaften.',
        ],
    ],
    'favorites' => [
        'title' => 'Favoriten',
        'lines' => [
            'Die Favoritenseite listet die Produkte auf, die Ihnen gefallen haben. Die Liste ist nur für den Besucher sichtbar.',
            'Fügen Sie ein Produkt mit dem Herz-Symbol auf seiner Karte hinzu.',
            'Öffnen Sie ein Produkt von hier oder entfernen Sie es aus den Favoriten.',
        ],
    ],
    'search' => [
        'title' => 'Suche',
        'lines' => [
            'Die Suche durchsucht Produkte, Kategorien und Ratgeberartikel nach einem Begriff und schlägt schon beim Tippen Ergebnisse vor.',
            'Geben Sie den gesuchten Begriff in das Suchfeld ein.',
            'Öffnen Sie aus den Ergebnissen ein Produkt, eine Kategorie oder einen Artikel.',
        ],
    ],
    'order_lookup' => [
        'title' => 'Bestellung abfragen',
        'lines' => [
            'Mit der Bestellabfrage prüfen Sie den Status Ihrer Bestellung ohne Konto. Bestelldaten werden in diesem Spiegel nicht gezeigt.',
            'Geben Sie die Angaben aus Ihrer Bestellbestätigung ein.',
            'Sehen Sie Status und Fortschritt der Bestellung.',
        ],
    ],
    'privacy_request' => [
        'title' => 'Datenschutzanfrage',
        'lines' => [
            'Diese Seite ist das Formular, um Ihre Rechte an Ihren personenbezogenen Daten auszuüben, etwa Auskunft, Berichtigung oder Löschung.',
            'Wählen Sie die Art der Anfrage und geben Sie Ihre Kontaktdaten an.',
            'Ihre Anfrage wird erfasst und nach Prüfung Ihrer Identität innerhalb der gesetzlichen Frist beantwortet.',
        ],
    ],
    'review_access' => [
        'title' => 'Bewertung abgeben',
        'lines' => [
            'Auf dieser Seite bewerten Sie ein gekauftes Produkt.',
            'Geben Sie die Angaben ein, die Ihnen zu Ihrer Bestellung zugesandt wurden.',
            'Nach der Prüfung gelangen Sie zum Bewertungsformular.',
        ],
    ],
    'cookie_preferences' => [
        'title' => 'Cookie-Einstellungen',
        'lines' => [
            'Hier wählen Sie, welche Cookie-Gruppen die Website nutzen darf. Notwendige Cookies sind für den Betrieb der Website erforderlich.',
            'Schalten Sie jede Cookie-Gruppe einzeln ein oder aus.',
            'Sie können Ihre Auswahl jederzeit auf dieser Seite ändern.',
        ],
    ],
    'finder' => [
        'title' => 'Welches Plissee passt zu mir',
        'lines' => [
            'Diese Seite hilft Ihnen mit wenigen Fragen, das passende Plissee zu finden.',
            'Wählen Sie den Raum, Ihren Lichtbedarf und Ihren Wunsch nach Privatsphäre.',
            'Passende Produkte werden vorgeschlagen; mit einem Maß sehen Sie sofort den Preis.',
        ],
    ],
    'samples' => [
        'title' => 'Stoffmuster',
        'lines' => [
            'Hier fordern Sie Stoffmuster an, um sie vor dem Kauf zu Hause anzusehen.',
            'Wählen Sie die gewünschten Stoffe und Farben.',
            'Geben Sie Ihre Lieferdaten ein und senden Sie die Anfrage ab.',
        ],
    ],
    'version_history' => [
        'title' => 'Versionsverlauf',
        'lines' => [
            'Diese Seite listet die Versionsänderungen der Website auf.',
        ],
    ],
    'auth_login' => [
        'title' => 'Anmelden',
        'lines' => [
            'Die Anmeldeseite führt Sie mit E-Mail-Adresse und Passwort in Ihr Kundenkonto. Dort sehen Sie Ihre Bestellungen, Adressen, Termine und Rechnungen.',
            'Geben Sie E-Mail-Adresse und Passwort ein.',
            'Haben Sie Ihr Passwort vergessen, nutzen Sie die Seite zum Zurücksetzen.',
        ],
    ],
    'auth_register' => [
        'title' => 'Registrieren',
        'lines' => [
            'Die Registrierung legt ein Kundenkonto an. Ein Konto ist nicht nötig; Sie können auch als Gast bestellen.',
            'Geben Sie Namen, E-Mail-Adresse und ein Passwort ein.',
            'Mit einem Konto verwalten Sie Bestellungen und Adressen an einem Ort.',
        ],
    ],
    'auth_password_reset_request' => [
        'title' => 'Passwort vergessen',
        'lines' => [
            'Haben Sie Ihr Passwort vergessen, sendet diese Seite Ihnen per E-Mail einen Link zum Festlegen eines neuen.',
            'Geben Sie die E-Mail-Adresse Ihres Kontos ein.',
            'Legen Sie mit dem Link in der E-Mail ein neues Passwort fest.',
        ],
    ],
];
