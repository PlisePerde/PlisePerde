<?php

declare(strict_types=1);

return [
    /** Services a visitor can tick in the product wizard; each one is an appointment kind (config/appointments.php). */
    'service_kinds' => ['installation', 'measurement'],

    /*
    | Option groups that share one step on a phone when they follow each other (Q-09: "Montaj ve profil").
    */
    'shared_steps' => [['mounting', 'profile_colour']],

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
];
