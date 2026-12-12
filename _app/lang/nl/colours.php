<?php

declare(strict_types=1);

return [
    'title' => 'Kleuren',
    'fields' => [
        'name' => 'Kleurnaam',
        'code' => 'Code',
        'hex' => 'Kleurwaarde',
        'family' => 'Kleurfamilie',
        'family_hint' => 'Het kleurfilter van een categoriepagina filtert op deze familie.',
        'active' => 'Actief',
        'used' => 'Producten',
        'colours' => 'Kleuren',
        'colours_hint' => 'Optioneel. De eerste kleur is de hoofdkleur. Blijft dit leeg, dan wordt nergens een kleur getoond.',
        'series' => 'Kleurserie',
        'series_hint' => 'Voeg het product toe aan de serie van zijn andere kleuren, zodat zoekmachines één productfamilie zien.',
    ],
    'series' => [
        'title' => 'Kleurseries',
        'name' => 'Serienaam',
        'name_hint' => 'De algemene productnaam zonder kleur. Zonder naam in een taal wordt de serie daar niet vermeld.',
        'description' => 'Beschrijving van de serie',
        'members' => 'Leden van de serie',
        'products' => 'Producten',
        'products_hint' => 'Een product hoort bij hoogstens één serie. Elk lid heeft een eigen, afwijkende kleur nodig.',
        'count' => 'Leden',
        'taken' => 'Een van de gekozen producten zit in een andere kleurserie.',
    ],
    'product' => [
        'colour' => 'Stofkleur',
        'material' => 'Materiaal',
        'material_hint' => 'Vul alleen het werkelijke materiaal in. Blijft dit leeg, dan wordt niets getoond.',
        'gtin' => 'Streepjescode (GTIN)',
        'gtin_hint' => 'Alleen invullen als het product een echte streepjescode heeft: 8, 12, 13 of 14 cijfers.',
        'mpn' => 'Artikelnummer van de fabrikant (MPN)',
        'mpn_hint' => 'Vul alleen het echte nummer van de fabrikant in, niet de artikelcode van de winkel.',
        'shipping_fee_unit' => 'Verzendkosten (1 stuk): :amount',
        'shipping_free_unit' => 'Dit product wordt gratis verzonden.',
        'shipping_fee' => 'Verzendkosten (:size, 1 stuk): :amount',
        'shipping_free' => 'Dit product wordt in de maat :size gratis verzonden.',
    ],
];
