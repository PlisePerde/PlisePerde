<?php

declare(strict_types=1);

return [
    'errors' => [
        'points_incomplete' => 'Vul voor een driepuntsmeting alle drie waarden van een zijde in.',
        'points_disagree' => 'De gemeten breedte moet de kleinste van de drie zijn en de hoogte de grootste.',
        'not_measurement_visit' => 'Maten kunnen alleen worden ingevoerd voor een meetafspraak.',
        'not_in_progress' => 'De afspraak moet gestart zijn voordat maten kunnen worden ingevoerd.',
        'size_missing' => 'Voor elke regel zijn een breedte en een hoogte vereist.',
        'unknown_line' => 'Deze regel is geen maatwerkregel van de bestelling.',
        'out_of_limits' => 'De maat van het team valt buiten de maatgrenzen van het product en kan niet worden opgeslagen.',
        'cannot_reprice' => 'De prijs van deze regel kon niet opnieuw worden berekend (winkelwagenbron ontbreekt).',
        'production_started' => 'De productie van deze regel is gestart; de maat kan niet meer wijzigen.',
        'stock_missing' => 'Het materiaal dat voor de nieuwe maat nodig is, is niet op voorraad.',
    ],
    'mail' => [
        'subject' => 'De maten van uw bestelling :number zijn bijgewerkt',
        'heading' => 'Uw maten zijn bijgewerkt',
        'body' => 'Voor uw bestelling :number hebben we de maat gebruikt die ons team ter plaatse heeft gemeten. De bijgewerkte maten staan hieronder.',
        'up' => 'Het totaal van uw bestelling is :amount hoger geworden. Ons team neemt contact met u op over de betaling van het verschil.',
        'down' => 'Het totaal van uw bestelling is :amount lager geworden. Ons team neemt contact met u op over de terugbetaling van het verschil.',
        'same' => 'Het totaal van uw bestelling is niet gewijzigd.',
    ],
    'task' => [
        'three_points' => 'Driepuntsmeting (optioneel)',
        'three_points_hint' => 'Zijn alle drie ingevuld, dan krijgt de breedte de kleinste en de hoogte de grootste waarde.',
        'points' => ['wt' => 'Breedte boven', 'wm' => 'Breedte midden', 'wb' => 'Breedte onder', 'hl' => 'Hoogte links', 'hc' => 'Hoogte midden', 'hr' => 'Hoogte rechts'],
        'action' => 'Gemeten maten invoeren',
        'customer_size' => 'Door de klant opgegeven maat: :width × :height mm',
        'width' => 'Gemeten breedte',
        'height' => 'Gemeten hoogte',
    ],
];
