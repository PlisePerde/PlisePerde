<?php

declare(strict_types=1);

return [
    'title' => 'Farben',
    'fields' => [
        'name' => 'Farbname',
        'code' => 'Code',
        'hex' => 'Farbwert',
        'family' => 'Farbfamilie',
        'family_hint' => 'Der Farbfilter einer Kategorieseite filtert nach dieser Familie.',
        'active' => 'Aktiv',
        'used' => 'Produkte',
        'colours' => 'Farben',
        'colours_hint' => 'Optional. Die erste Farbe ist die Hauptfarbe. Bleibt das Feld leer, wird nirgends eine Farbe angezeigt.',
        'series' => 'Farbserie',
        'series_hint' => 'Fügen Sie das Produkt der Serie seiner anderen Farben hinzu, damit Suchmaschinen eine Produktfamilie erkennen.',
    ],
    'series' => [
        'title' => 'Farbserien',
        'name' => 'Serienname',
        'name_hint' => 'Der allgemeine Produktname ohne Farbe. Ohne Namen in einer Sprache wird die Serie dort nicht ausgewiesen.',
        'description' => 'Beschreibung der Serie',
        'members' => 'Artikel der Serie',
        'products' => 'Produkte',
        'products_hint' => 'Ein Produkt gehört höchstens zu einer Serie. Jeder Artikel braucht eine eigene, abweichende Farbe.',
        'count' => 'Artikel',
        'taken' => 'Eines der gewählten Produkte gehört zu einer anderen Farbserie.',
    ],
    'product' => [
        'colour' => 'Stofffarbe',
        'material' => 'Material',
        'material_hint' => 'Tragen Sie nur das tatsächliche Material ein. Bleibt das Feld leer, wird nichts angezeigt.',
        'gtin' => 'Barcode (GTIN)',
        'gtin_hint' => 'Nur eintragen, wenn das Produkt einen echten Barcode hat: 8, 12, 13 oder 14 Ziffern.',
        'mpn' => 'Herstellerteilenummer (MPN)',
        'mpn_hint' => 'Tragen Sie nur die echte Teilenummer des Herstellers ein, nicht die Artikelnummer des Shops.',
        'shipping_fee_unit' => 'Versandkosten (1 Stück): :amount',
        'shipping_free_unit' => 'Dieses Produkt wird versandkostenfrei geliefert.',
        'shipping_fee' => 'Versandkosten (:size, 1 Stück): :amount',
        'shipping_free' => 'Dieses Produkt wird im Maß :size versandkostenfrei geliefert.',
    ],
];
