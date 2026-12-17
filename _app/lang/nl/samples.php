<?php

declare(strict_types=1);

// The fabric sample page.
return [
    'title' => 'Stofstalen',
    'intro' => 'Bekijk kleur en structuur in uw eigen licht.',
    'cta' => 'Staal bestellen',
    'free' => 'Stalen zijn gratis.',
    'fee' => 'Kosten staal: :amount',
    'colour' => 'Kleur',
    'search' => 'Stof zoeken',
    'all' => 'Alle',
    'no_match' => 'Geen stof past bij deze filters.',
    'empty' => 'Op dit moment worden er geen stalen verstuurd.',
    'to_cart' => 'Naar winkelwagen',
    'too_many' => 'Te veel verzoeken. Probeer het zo opnieuw.',
    'max' => 'Tot :count stalen per bestelling',
    'in_cart' => 'In winkelwagen',
    'chosen' => '{1} 1 van :max stalen gekozen|[2,*] :count van :max stalen gekozen',
    'chosen_open' => '{1} 1 staal gekozen|[2,*] :count stalen gekozen',
    'limit_reached' => 'Limiet voor stalen bereikt.',
    'locked' => 'Limiet bereikt',
    'clear' => 'Filters wissen',
    'tray' => 'Gekozen stalen',
    'series' => 'Serie',
    'set_count' => '{1} 1 stof|[2,*] :count stoffen',
    'picker_label' => 'Kies uw stoffen',
    'picker_status' => 'Gekozen: :chosen · Nog mogelijk: :left',
    'picker_none' => 'Kies minstens één stof om deze in de winkelwagen te leggen.',
    'picker_added' => '{1} 1 staal in de winkelwagen gelegd.|[2,*] :count stalen in de winkelwagen gelegd.',
    // Structured data of a sample set (ADR-0834).
    'schema' => [
        'unit' => 'stalen',
        'free' => 'Gratis',
        'fabric_count' => 'Stoffen in de set',
        'max_per_order' => 'Maximaal aantal stalen per bestelling',
        'fee' => 'Prijs van het staal',
        'shipping' => 'Verzending van de stalen',
    ],
];
