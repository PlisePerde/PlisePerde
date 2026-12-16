<?php

declare(strict_types=1);

return [
    'badge' => ['made_to_measure' => 'Op maat', 'made_to_measure_hint' => 'Op maat van uw raam gemaakt; voor maatwerk geldt geen herroepingsrecht.', 'new' => 'Nieuw'],
    'sku' => 'Artikelnummer',
    'tabs' => [
        'label' => 'Productinformatie',
        'description' => 'Beschrijving',
        'specs' => 'Kenmerken',
        'description_heading' => ':name in het kort',
        'specs_heading' => 'Technische gegevens: :name',
        'reviews' => 'Beoordelingen',
        'questions' => 'Vragen',
    ],
    'shell' => [
        'open_menu' => 'Menu openen',
        'menu' => 'Menu',
        'whatsapp' => 'Stuur ons een bericht via WhatsApp',
    ],
    'warranty' => [
        'title' => 'Garantie',
        'months' => '{1} :count maand|[2,*] :count maanden',
        'unit' => '{1} maand|[2,*] maanden',
        'components' => ['motor' => 'Motor', 'mechanism' => 'Mechanisme', 'fabric' => 'Stof', 'profile' => 'Profiel'],
    ],
    // The short names the page prints for two of the facts; the long names above stay in the mirrors and the panel.
    'facts_short' => [
        'hs_code' => 'HS',
        'gtin' => 'GTIN',
        'mpn' => 'MPN',
    ],
    'facts' => [
        'origin' => 'Herkomst',
        'material' => 'Materiaal',
        'availability' => 'Voorraad',
        'warranty' => 'Garantie',
        'weight' => 'Pakketgewicht',
        'package' => 'Pakketafmetingen',
        'hs_code' => 'HS-code',
        'tags' => 'Trefwoorden',
        'at_size' => '(bij :size)',
        'gtin' => 'Barcodenummer (GTIN/EAN)',
        'mpn' => 'Fabrikantcode (MPN)',
        'in_stock' => 'Op voorraad',
        'low_stock' => 'Bijna uitverkocht',
        'out_of_stock' => 'Niet op voorraad',
        'rating' => ':average (:count beoordelingen)',
        'rating_count' => '(:count beoordelingen)',
        'rating_photos' => 'Beoordelingen met foto’s beschikbaar',
        'rating_label' => 'Klantbeoordeling',
    ],
    'dispatch' => [
        'text' => 'Bestelt u vandaag, dan gaat het pakket op :date naar de vervoerder.',
        'load' => 'Productiedrukte: :state',
        'states' => ['low' => 'Laag', 'busy' => 'Hoog', 'overloaded' => 'Zeer hoog; vertraging is mogelijk'],
    ],
];
