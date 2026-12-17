<?php

declare(strict_types=1);

// The fabric sample page.
return [
    'title' => 'Échantillons de tissu',
    'intro' => 'Voyez la couleur et la texture chez vous.',
    'cta' => 'Commander un échantillon',
    'free' => 'Les échantillons sont gratuits.',
    'fee' => 'Frais d’échantillon : :amount',
    'colour' => 'Couleur',
    'search' => 'Chercher un tissu',
    'all' => 'Tous',
    'no_match' => 'Aucun tissu ne correspond à ces filtres.',
    'empty' => 'Les échantillons ne sont pas envoyés pour le moment.',
    'to_cart' => 'Voir le panier',
    'too_many' => 'Trop de demandes. Réessayez dans un instant.',
    'max' => 'Jusqu’à :count échantillons par commande',
    'in_cart' => 'Dans le panier',
    'chosen' => '{1} 1 échantillon sur :max choisi|[2,*] :count échantillons sur :max choisis',
    'chosen_open' => '{1} 1 échantillon choisi|[2,*] :count échantillons choisis',
    'limit_reached' => 'Limite d’échantillons atteinte.',
    'locked' => 'Limite atteinte',
    'clear' => 'Effacer les filtres',
    'tray' => 'Échantillons choisis',
    'series' => 'Série',
    'set_count' => '{1} 1 tissu|[2,*] :count tissus',
    'picker_label' => 'Choisissez vos tissus',
    'picker_status' => 'Choisis : :chosen · Encore possibles : :left',
    'picker_none' => 'Choisissez au moins un tissu pour l’ajouter au panier.',
    'picker_added' => '{1} 1 échantillon ajouté au panier.|[2,*] :count échantillons ajoutés au panier.',
    // Structured data of a sample set (ADR-0834).
    'schema' => [
        'unit' => 'échantillons',
        'free' => 'Gratuit',
        'fabric_count' => 'Tissus du coffret',
        'max_per_order' => 'Échantillons maximum par commande',
        'fee' => 'Prix de l’échantillon',
        'shipping' => 'Envoi des échantillons',
    ],
];
