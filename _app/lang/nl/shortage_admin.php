<?php

declare(strict_types=1);

return [
    'title' => 'Materiaaltekorten',
    'material' => 'Materiaal',
    'order' => 'Bestelling',
    'quantity' => 'Aantal',
    'expected' => 'Verwachte datum',
    'lead_days' => 'Levertijd (dagen)',
    'status' => 'Status',
    'created' => 'Aangemaakt',
    'allocate' => 'Uit voorraad dekken',
    'allocate_confirm' => 'Hiermee worden alle openstaande tekorten van dit materiaal in volgorde uit voorraad gedekt, niet alleen deze regel. Doorgaan?',
    'cancel' => 'Annuleren',
    'allocated' => 'Gedekte tekorten: :count',
    'cancelled' => 'Tekort geannuleerd.',
    'not_allowed' => 'Niet mogelijk: het tekort is niet meer open.',
    'empty' => 'Geen openstaande materiaaltekorten',
    'empty_description' => 'Orderregels die de voorraad niet dekt, staan hier.',
    'statuses' => [
        'open' => 'Open',
        'covered' => 'Gedekt',
        'cancelled' => 'Geannuleerd',
    ],
];
