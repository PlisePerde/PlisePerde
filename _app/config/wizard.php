<?php

declare(strict_types=1);

return [
    /** Services a visitor can tick in the product wizard; each one is an appointment kind (config/appointments.php). */
    'service_kinds' => ['installation', 'measurement'],

    /*
    | Query-string names of the product wizard per language (SHB-21): width and height in millimetres, chosen option values,
    | quantity, chosen services, the open step and the cart line being edited. Only these names are read from the address; anything else is ignored.
    */
    'query' => [
        'tr' => ['variant' => 'varyant', 'width' => 'en', 'height' => 'boy', 'choices' => 'secim', 'quantity' => 'adet', 'services' => 'hizmet', 'step' => 'adim', 'edit' => 'duzenle'],
        'en' => ['variant' => 'variant', 'width' => 'width', 'height' => 'height', 'choices' => 'options', 'quantity' => 'qty', 'services' => 'services', 'step' => 'step', 'edit' => 'edit'],
        'de' => ['variant' => 'variante', 'width' => 'breite', 'height' => 'hoehe', 'choices' => 'auswahl', 'quantity' => 'menge', 'services' => 'leistungen', 'step' => 'schritt', 'edit' => 'bearbeiten'],
        'fr' => ['variant' => 'variante', 'width' => 'largeur', 'height' => 'hauteur', 'choices' => 'choix', 'quantity' => 'quantite', 'services' => 'services', 'step' => 'etape', 'edit' => 'modifier'],
        'nl' => ['variant' => 'variant', 'width' => 'breedte', 'height' => 'hoogte', 'choices' => 'keuze', 'quantity' => 'aantal', 'services' => 'diensten', 'step' => 'stap', 'edit' => 'bewerken'],
    ],

    /*
    | Query-string names of the price calculator per language (ADR-0841): the product (its slug), width and height in centimetres,
    | the mounting (a value key) and the quantity. Only a link the visitor copies or sends carries them; the page's own
    | address stays clean (ADR-0858). No page draws them as a link, and the page's canonical address carries none of them (ADR-0836).
    */
    'calculator_query' => [
        'tr' => ['product' => 'urun', 'width' => 'en', 'height' => 'boy', 'mounting' => 'montaj', 'quantity' => 'adet'],
        'en' => ['product' => 'product', 'width' => 'width', 'height' => 'height', 'mounting' => 'mounting', 'quantity' => 'qty'],
        'de' => ['product' => 'produkt', 'width' => 'breite', 'height' => 'hoehe', 'mounting' => 'montage', 'quantity' => 'menge'],
        'fr' => ['product' => 'produit', 'width' => 'largeur', 'height' => 'hauteur', 'mounting' => 'pose', 'quantity' => 'quantite'],
        'nl' => ['product' => 'product', 'width' => 'breedte', 'height' => 'hoogte', 'mounting' => 'montage', 'quantity' => 'aantal'],
    ],
];
