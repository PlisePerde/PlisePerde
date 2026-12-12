<?php

declare(strict_types=1);

return [
    'title' => 'Couleurs',
    'fields' => [
        'name' => 'Nom de la couleur',
        'code' => 'Code',
        'hex' => 'Valeur de la couleur',
        'family' => 'Famille de couleurs',
        'family_hint' => 'Le filtre de couleur d’une catégorie s’appuie sur cette famille.',
        'active' => 'Active',
        'used' => 'Produits',
        'colours' => 'Couleurs',
        'colours_hint' => 'Facultatif. La première couleur est la principale. Si le champ reste vide, aucune couleur n’est affichée.',
        'series' => 'Série de couleurs',
        'series_hint' => 'Ajoutez le produit à la série de ses autres couleurs pour que les moteurs de recherche y voient une seule famille.',
    ],
    'series' => [
        'title' => 'Séries de couleurs',
        'name' => 'Nom de la série',
        'name_hint' => 'Le nom général du produit, sans couleur. Sans nom dans une langue, la série n’y est pas déclarée.',
        'description' => 'Description de la série',
        'members' => 'Membres de la série',
        'products' => 'Produits',
        'products_hint' => 'Un produit appartient à une seule série au maximum. Chaque membre doit avoir sa propre couleur.',
        'count' => 'Membres',
        'taken' => 'L’un des produits choisis appartient à une autre série de couleurs.',
    ],
    'product' => [
        'colour' => 'Couleur du tissu',
        'material' => 'Matière',
        'material_hint' => 'N’indiquez que la matière réelle. Si le champ reste vide, rien n’est affiché.',
        'gtin' => 'Code-barres (GTIN)',
        'gtin_hint' => 'À renseigner seulement si le produit a un vrai code-barres : 8, 12, 13 ou 14 chiffres.',
        'mpn' => 'Référence fabricant (MPN)',
        'mpn_hint' => 'Indiquez uniquement la référence donnée par le fabricant, pas le code article de la boutique.',
        'shipping_fee_unit' => 'Frais de livraison (1 article) : :amount',
        'shipping_free_unit' => 'Ce produit est livré gratuitement.',
        'shipping_fee' => 'Frais de livraison (:size, 1 article) : :amount',
        'shipping_free' => 'Ce produit est livré gratuitement en dimension :size.',
    ],
];
