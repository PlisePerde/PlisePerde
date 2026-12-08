<?php

declare(strict_types=1);

// Customer e-mails about a package.
return [
    'handed_over' => [
        'subject' => 'Uw pakket is bij de vervoerder, :number',
        'heading' => 'Uw pakket is onderweg',
        'body' => 'Het pakket met trackingnummer :tracking van bestelling :number is aan de vervoerder overgedragen.',
    ],
    'out_for_delivery' => [
        'subject' => 'Uw pakket wordt vandaag bezorgd, :number',
        'heading' => 'Uw pakket komt vandaag',
        'body' => 'Het pakket met trackingnummer :tracking van bestelling :number wordt bezorgd. Zorg ervoor dat er iemand op het afleveradres is.',
    ],
    'delivered' => [
        'subject' => 'Uw pakket is bezorgd, :number',
        'heading' => 'Uw pakket is bezorgd',
        'body' => 'Het pakket met trackingnummer :tracking van bestelling :number is bezorgd.',
    ],
    'delivery_failed' => [
        'subject' => 'Uw pakket kon niet worden bezorgd, :number',
        'heading' => 'Bezorgen is niet gelukt',
        'body' => 'Het pakket met trackingnummer :tracking van bestelling :number kon niet worden bezorgd. U kunt contact opnemen met de vervoerder of met ons.',
    ],
];
