<?php

declare(strict_types=1);

return [
    'title' => 'Automatisierungen',
    'automation' => 'Automatisierung',
    'kind' => 'Art',
    'channels' => 'Kanäle',
    'status' => 'Status',
    'stats' => 'Letzte :days Tage (gesendet / übersprungen / fehlgeschlagen)',
    'switch_on' => 'Einschalten',
    'switch_off' => 'Ausschalten',
    'switched_on' => 'Automatisierung eingeschaltet.',
    'switched_off' => 'Automatisierung ausgeschaltet; wartende Schritte wurden abgebrochen.',
    'send_test' => 'Test senden',
    'send_test_help' => 'Die Test-E-Mail geht nur an Ihre eigene Adresse und zählt nicht in der Statistik.',
    'test_sent' => 'Test-E-Mail an :address gesendet.',
    'language' => 'Sprache',
    'kinds' => [
        'transactional' => 'Transaktional',
        'commercial' => 'Werblich',
        'internal' => 'Interne Warnung',
    ],
    'ch' => [
        'email' => 'E-Mail',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'panel' => 'Panel',
    ],
    'name' => [
        'abandoned_cart' => 'Abgebrochener Warenkorb',
        'review_invite' => 'Bewertungseinladung',
        'back_in_stock' => 'Wieder auf Lager',
        'low_stock' => 'Warnung bei niedrigem Bestand',
        'bank_transfer_reminder' => 'Erinnerung an Überweisung',
    ],
    'back_in_stock_mismatch' => 'Die Automatisierung ist aktiv, aber die Schaltflächen sind hier ausgeblendet: :areas.',
    'areas' => [
        'product_slider' => 'Produkt-Slider',
        'product_card' => 'Produktkarte',
        'category' => 'Kategorie',
        'search' => 'Suchergebnisse',
    ],
];
