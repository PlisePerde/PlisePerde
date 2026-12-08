<?php

declare(strict_types=1);

return [
    'greeting' => 'Goedendag,',
    'view_order' => 'Bestelling bekijken',
    'payment_failed' => [
        'subject' => 'De betaling voor bestelling :number is niet gelukt',
        'body' => 'De gecontroleerde betaling voor bestelling :number is niet voltooid en er is niets van uw kaart afgeschreven. U kunt het opnieuw proberen via de bestelpagina.',
    ],
    'cash_on_delivery' => [
        'subject' => 'Uw bestelling :number is ontvangen; betaling bij levering wacht op bevestiging',
        'body' => 'Uw bestelling :number is ontvangen. Ons team bevestigt de bestelling binnen :hours uur; daarna wordt deze voorbereid en betaalt u bij levering. U hoeft nu niets te betalen. Op de bestelpagina volgt u de voortgang.',
    ],
    'transfer_rejected' => [
        'subject' => 'De overschrijving voor bestelling :number kon niet worden bevestigd',
        'body' => 'We konden de betaling voor bestelling :number niet bevestigen. Op de bestelpagina kunt u een nieuw betaalbewijs uploaden.',
        'short_body' => 'Voor bestelling :number is :amount te weinig ontvangen. Maak het ontbrekende bedrag over naar dezelfde rekening en upload het betaalbewijs op de bestelpagina.',
    ],
    'delivery_date' => [
        'subject' => 'De leverdatum van bestelling :number is gewijzigd',
        'body' => 'De uiterste leverdatum van bestelling :number is nu :new in plaats van :old.',
        'reason' => 'Reden: :reason',
    ],
];
