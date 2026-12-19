<?php

declare(strict_types=1);

/** The About page (ADR-0854): the words around the facts that App\Services\Store\AboutSheet reads from the settings and the catalogue. */
return [
    'statement' => 'Jedes Fenster ist anders. Jedes Plissee auch.',
    'lead' => 'Der Preis vor der Bestellung am Bildschirm, der Stoff vor der Entscheidung in Ihrer Hand.',
    'years' => 'Seit :count Jahren Fertigung nach Maß',
    'figures' => [
        'models' => 'Plissee-Modelle',
        'colours' => 'Stofffarben',
        'provinces' => 'Provinzen mit Service vor Ort',
        'reviews' => 'Kundenbewertungen',
    ],
    'sheet' => [
        'brand' => 'Marke',
        'company' => 'Firmenname',
        'founded' => 'Gegründet',
        'address' => 'Adresse des Ladens',
        'phone' => 'Telefon',
        'email' => 'E-Mail',
        'author' => 'Autor der Ratgeber',
    ],
    'promises' => [
        'measure' => ['title' => 'Verantwortung beim Messen', 'text' => 'Wie Sie messen und wer für die Maße verantwortlich ist, steht schriftlich fest.'],
        'delivery' => ['title' => 'Lieferbedingungen', 'text' => 'Fertigungszeit und Versandbedingungen lassen sich vorab lesen. Ist in der Werkstatt Platz, kommt eine vor {order_cutoff} Uhr bestätigte Bestellung in die Planung desselben Tages.'],
        'return' => ['title' => 'Rückgabe und Widerruf', 'text' => 'Die Grenze des Widerrufsrechts bei Maßanfertigungen und der Weg der Rückgabe sind klar beschrieben.'],
        'warranty' => ['title' => 'Garantie', 'text' => 'Garantieumfang und die Schritte zur Anmeldung stehen in einem eigenen Text.'],
        'privacy' => ['title' => 'Personenbezogene Daten', 'text' => 'Warum und wie Daten verarbeitet werden, steht in der Datenschutzerklärung.'],
        'seller' => ['title' => 'Angaben zum Verkäufer', 'text' => 'Name und Kontaktdaten des Verkäufers sind öffentlich einsehbar.'],
    ],
    'figures_title' => 'Plise Perde in Zahlen',
    'sheet_title' => 'Firmendaten',
    'steps_title' => 'Vom Maß zum Fenster',
    'steps_intro' => 'Drei Schritte, ein Ansprechpartner: Maß, Stoff, Montage.',
    'promises_title' => 'Sicherheit und Transparenz',
    'promises_intro' => 'Den schriftlichen Text zu jedem Versprechen können Sie vor der Bestellung öffnen.',
    'visit_title' => 'Besuchen Sie unser Geschäft',
    'visit_text' => 'Sehen Sie die Stoffe vor Ort und besprechen Sie Ihre Maße persönlich.',
    'visit_appointment' => 'Termin vereinbaren',
    'visit_whatsapp' => 'Per WhatsApp schreiben',
    'visit_directions' => 'Route planen',
    'visit_hours' => 'Öffnungszeiten',
    'visit_address' => 'Adresse',
];
