<?php

declare(strict_types=1);

// The contact page form.
return [
    'title' => 'Schrijf ons',
    'kinds' => ['message' => 'Bericht sturen', 'callback' => 'Bel mij terug'],
    'fields' => [
        'topic' => 'Onderwerp',
        'name' => 'Uw naam',
        'email' => 'E-mail',
        'phone' => 'Telefoon',
        'preferred_time' => 'Beste tijd om te bellen',
        'message' => 'Uw bericht',
    ],
    'attributes' => [
        'topic' => 'onderwerp',
        'name' => 'naam',
        'email' => 'e-mail',
        'phone' => 'telefoon',
        'preferred_time' => 'voorkeurstijd',
        'message' => 'bericht',
    ],
    'send' => 'Versturen',
    'sent' => 'Uw verzoek is ontvangen. We nemen snel contact op.',
    'too_many' => 'Te veel inzendingen.',
    'privacy' => 'Uw gegevens worden alleen gebruikt om uw verzoek te beantwoorden.',
];
