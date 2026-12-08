<?php

declare(strict_types=1);

return [
    'title' => 'Automatiseringen',
    'automation' => 'Automatisering',
    'kind' => 'Soort',
    'channels' => 'Kanalen',
    'status' => 'Status',
    'stats' => 'Laatste :days dagen (verzonden / overgeslagen / mislukt)',
    'switch_on' => 'Aanzetten',
    'switch_off' => 'Uitzetten',
    'switched_on' => 'Automatisering aangezet.',
    'switched_off' => 'Automatisering uitgezet; wachtende stappen zijn geannuleerd.',
    'send_test' => 'Test verzenden',
    'send_test_help' => 'De test-e-mail gaat alleen naar uw eigen adres en telt niet mee in de statistieken.',
    'test_sent' => 'Test-e-mail verzonden naar :address.',
    'language' => 'Taal',
    'kinds' => [
        'transactional' => 'Transactioneel',
        'commercial' => 'Commercieel',
        'internal' => 'Interne melding',
    ],
    'ch' => [
        'email' => 'E-mail',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'panel' => 'Beheeromgeving',
    ],
    'name' => [
        'abandoned_cart' => 'Verlaten winkelwagen',
        'review_invite' => 'Uitnodiging voor beoordeling',
        'back_in_stock' => 'Weer op voorraad',
        'low_stock' => 'Melding lage voorraad',
        'bank_transfer_reminder' => 'Herinnering bankoverschrijving',
    ],
    'back_in_stock_mismatch' => 'De automatisering staat aan, maar de knoppen zijn hier uitgeschakeld: :areas.',
    'areas' => [
        'product_slider' => 'productsliders',
        'product_card' => 'productkaart',
        'category' => 'categorie',
        'search' => 'zoekresultaten',
    ],
];
