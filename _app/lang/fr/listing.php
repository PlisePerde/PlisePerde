<?php

declare(strict_types=1);

return [
    'shipping_service' => 'Livraison standard',
    'quick_filters' => 'Filtres rapides',
    'params' => [
        'features' => 'critere',
        'color' => 'couleur', 'light' => 'lumiere', 'mechanism' => 'mecanisme', 'fabric' => 'tissu', 'mounting' => 'pose',
        'min' => 'min', 'max' => 'max', 'stock' => 'stock', 'sale' => 'promo', 'rating' => 'note',
        'width' => 'largeur', 'height' => 'hauteur', 'sort' => 'tri', 'page' => 'page',
    ],
    'sort_values' => [
        'recommended' => 'recommande', 'best_selling' => 'meilleures-ventes', 'newest' => 'nouveautes',
        'price_asc' => 'prix-croissant', 'price_desc' => 'prix-decroissant', 'rating' => 'note',
    ],
    'light_values' => ['sheer' => 'transparent', 'semi_blackout' => 'tamisant', 'blackout' => 'occultant'],
    'light_labels' => ['sheer' => 'Transparent', 'semi_blackout' => 'Tamisant', 'blackout' => 'Occultant'],
    'groups' => [
        'features' => 'Caractéristiques',
        'color' => 'Couleur', 'light' => 'Opacité', 'mechanism' => 'Mécanisme', 'fabric' => 'Tissu', 'mounting' => 'Type de fixation',
        'price' => 'Prix (:currency)', 'availability' => 'Stock et promotions', 'rating' => 'Note', 'size' => 'Adapté à mes dimensions',
    ],
    'sorts' => [
        'recommended' => 'Recommandé', 'best_selling' => 'Meilleures ventes', 'newest' => 'Nouveautés',
        'price_asc' => 'Prix croissant', 'price_desc' => 'Prix décroissant', 'rating' => 'Note',
    ],
    'in_stock' => 'En stock uniquement',
    'on_sale' => 'En promotion',
    'rating_from' => '[0,1] :stars étoile et plus|[2,*] :stars étoiles et plus',
    'width_cm' => 'Largeur (cm)',
    'height_cm' => 'Hauteur (cm)',
    'clear_all' => 'Tout effacer',
    'show_results' => '[0,1] Appliquer les filtres (:count produit)|[2,*] Appliquer les filtres (:count produits)',
    'filter_button' => 'Filtrer (:count)',
    'previous' => 'Afficher les produits précédents',
    'no_results' => 'Aucun produit ne correspond à ces filtres.',
    'loaded_more' => '[0,1] :count produit supplémentaire affiché.|[2,*] :count produits supplémentaires affichés.',
    'price_chip' => ':min – :max',
    'range_error' => 'Saisissez une dimension entre :min et :max cm.',
    'range' => ':from–:to sur :total produits',
    'remove_last' => 'Retirer le dernier filtre : :label',
    'update_failed' => 'La liste n’a pas pu être actualisée. Vérifiez votre connexion et réessayez.',
    'sort_button' => 'Trier',
    'view_grid' => 'Vue en grille',
    'view_list' => 'Vue en liste',
    'columns_label' => 'Produits par ligne',
    'columns_choice' => '{1} :count produit par ligne|[2,*] :count produits par ligne',
    'view_label' => 'Affichage',
    'other_categories' => 'Autres catégories',
];
