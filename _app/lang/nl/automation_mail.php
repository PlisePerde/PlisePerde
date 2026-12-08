<?php

declare(strict_types=1);

return [
    'bank_transfer_reminder' => [
        'subject' => 'Wij wachten op uw overschrijving, :number',
        'heading' => 'Wij wachten op uw overschrijving',
        'body' => 'Uw overschrijving voor bestelling :number is nog niet bij ons binnen. Betaal vóór het uiterste betaalmoment, zodat uw bestelling gereserveerd blijft.',
        'note' => 'Hebt u al betaald? Dan kunt u dit bericht negeren; uw bestelling gaat in productie zodra de betaling op onze rekening staat.',
    ],
    'payment_confirmed' => [
        'subject' => 'Uw betaling is bevestigd, :number',
        'heading' => 'Uw betaling is bevestigd',
        'body' => 'Uw betaling van :amount voor bestelling :number is bevestigd. Uw bestelling is ingepland en wordt voorbereid.',
    ],
];
