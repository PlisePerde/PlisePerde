<?php

declare(strict_types=1);

return [
    'greeting' => 'Guten Tag, :name',
    'subtitle' => 'Verwalten Sie hier Ihre Bestellungen, Termine und Kontodaten.',
    'dealer_code' => 'Händlernummer :code',
    'actions' => [
        'title' => 'Das wartet auf Sie',
        'bank_transfer' => [
            'title' => 'Die Zahlung für Bestellung :number steht noch aus',
            'detail' => 'Frist für die Überweisung: :date. Danach wird die Bestellung storniert.',
            'label' => 'Zahlungsdaten',
        ],
        'appointment' => [
            'title' => 'Bevorstehender Termin: :kind',
            'detail' => ':date · :status',
            'label' => 'Meine Termine',
        ],
        'reviews' => [
            'title' => '{1} :count Produkt wartet auf Ihre Bewertung|[2,*] :count Produkte warten auf Ihre Bewertung',
            'detail' => 'Ihre Erfahrung hilft anderen Kunden.',
            'label' => 'Bewerten',
        ],
        'returns' => [
            'title' => '{1} Sie haben :count offene Rückgabe|[2,*] Sie haben :count offene Rückgaben',
            'detail' => 'Verfolgen Sie Status und Erstattung auf der Rückgabeseite.',
            'label' => 'Meine Rückgaben',
        ],
        'service_requests' => [
            'title' => '{1} Sie haben :count offene Serviceanfrage|[2,*] Sie haben :count offene Serviceanfragen',
            'detail' => 'Stand und Antworten sehen Sie auf der Serviceseite.',
            'label' => 'Meine Serviceanfragen',
        ],
    ],
    'active_order' => [
        'title' => 'Wo ist meine Bestellung?',
        'empty' => 'Derzeit ist keine Bestellung unterwegs.',
        'status' => 'Status',
        'carrier' => 'Sendungsnr.',
        'details' => 'Bestelldetails',
    ],
    'recent_orders' => [
        'title' => 'Letzte Bestellungen',
        'all' => 'Alle Bestellungen ansehen',
    ],
    'profile' => [
        'progress' => ':done von :total Schritten sind erledigt.',
        'done' => 'Erledigt',
        'complete' => 'Ergänzen',
        'benefit' => [
            'name' => 'Bestellungen und Belege tragen den richtigen Namen.',
            'email' => 'Bestellinfos und Passwort-Links erreichen Sie sicher.',
            'phone' => 'Melden Sie sich per Telefon an und bleiben Sie für die Lieferung erreichbar.',
            'phone_saved' => 'So erreichen wir Sie leicht zu Lieferung und Montage.',
            'address' => 'Bei der nächsten Bestellung entfällt die Adresseingabe.',
            'consent' => 'Sie entscheiden, wie Sie von uns hören möchten.',
        ],
        'title' => 'Konto vervollständigen',
        'percent' => 'Ihr Konto ist zu :percent % vollständig',
        'missing' => [
            'phone_saved' => 'Ergänzen Sie Ihre Telefonnummer',
            'name' => 'Vor- und Nachnamen ergänzen',
            'email' => 'E-Mail-Adresse bestätigen',
            'phone' => 'Telefonnummer bestätigen',
            'address' => 'Lieferadresse speichern',
            'consent' => 'Einwilligung für E-Mail und SMS speichern',
        ],
    ],
    'help' => [
        'whatsapp_name' => 'WhatsApp',
        'phone' => 'Telefon',
        'email' => 'E-Mail',
        'hours' => 'Öffnungszeiten',
        'title' => 'Brauchen Sie Hilfe?',
        'subtitle' => 'Fragen zu Aufmaß, Bestellung oder Montage? Schreiben Sie uns.',
        'whatsapp' => 'Per WhatsApp schreiben',
    ],
    'quick' => [
        'windows' => 'Meine Fenster',
        'title' => 'Schnellzugriff',
        'shop' => 'Weiter einkaufen',
        'measure' => 'Aufmaßtermin buchen',
        'orders' => 'Meine Bestellungen',
        'return' => 'Rückgabe anfragen',
        'service' => 'Serviceanfrage',
        'invoices' => 'Meine Rechnungen',
        'addresses' => 'Meine Adressen',
    ],
    'arrivals' => [
        'title' => 'Neuheiten',
        'subtitle' => 'Die neuesten Produkte der Kollektion.',
    ],
];
