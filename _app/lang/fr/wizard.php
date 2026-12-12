<?php

declare(strict_types=1);

/*
| The product wizard's own words.
*/
return [
    'variant' => 'Variante',
    'noscript' => 'JavaScript doit être activé dans votre navigateur pour configurer un store sur mesure.',
    'network' => 'Connexion impossible : le prix n’a pas été mis à jour. Nouvel essai en cours.',
    'edit_notice' => 'Vous modifiez une ligne de votre panier. En enregistrant, la nouvelle ligne remplace l’ancienne.',
    'edit_gone' => 'La ligne que vous vouliez modifier n’est pas dans votre panier.',
    'update_line' => 'Mettre à jour la ligne',
    'add_another_size' => 'Ajouter une autre dimension',
    'line_updated' => 'La ligne du panier a été mise à jour.',
    'product_gone' => 'Ce produit n’est plus en vente.',
    'fabric_gone' => 'Le tissu choisi n’est plus en vente.',
    'choice_gone' => 'L’un des choix de ce lien n’est plus proposé.',
    'guide_open' => 'Comment prendre les mesures ?',
    'missing_tooltip' => 'Manque : :items',
    'missing_toast' => 'Manque : :items',
    'price_line_label' => 'Total de la mesure :',
    'price_line_size' => ':size (:quantity pce)',
    'help_open' => 'Voir le guide de mesure et de montage',
    'line_invalid' => 'Une mesure de votre liste n’est plus valable ; modifiez-la ou supprimez-la.',
    'sold_out' => 'Épuisé',
    'invalid_number' => 'Saisissez une mesure valide (par exemple 120 ou 120,5).',
    'length_range' => 'Cette mesure doit être comprise entre :min et :max :unit.',
    'area_limit' => 'Avec ces choix, la surface ne peut pas dépasser :area m².',
    'value_limits' => 'Dimensions pour :option : largeur :min_width–:max_width cm, hauteur :min_height–:max_height cm.',
    'percent_on' => '+:percent %',
    'percent_off' => '−:percent %',
    'size_value' => ':width × :height cm',
    'not_chosen' => 'Non choisi',
    'reason' => [
        'excludes' => 'Ne peut pas être associé à :other.',
        'requires' => 'Indisponible avec :other.',
        'dimension_min' => ['width' => ':option exige une largeur d’au moins :value.', 'height' => ':option exige une hauteur d’au moins :value.', 'area' => ':option exige une surface d’au moins :value.'],
        'dimension_max' => ['width' => ':option est fabriqué jusqu’à :value de largeur.', 'height' => ':option est fabriqué jusqu’à :value de hauteur.', 'area' => ':option est fabriqué jusqu’à :value de surface.'],
    ],
    'detail' => [
        'title' => 'Détail du prix',
        'base' => 'Prix de base',
        'option' => 'Supplément d’option',
        'dealer_discount' => 'Remise revendeur',
        'campaign' => 'Remise promotionnelle',
        'retail_price' => 'Prix catalogue',
    ],
    'add_measure' => 'Ajouter une dimension',
    'support_title' => 'Un doute sur la dimension ou les options ?',
    'support_text' => 'Posez vos questions sur la prise de mesures et les options du produit directement sur WhatsApp.',
    'support_button' => 'Obtenir de l’aide sur WhatsApp',
    'support_message' => 'Bonjour, j’aimerais de l’aide pour la dimension et les options de :name. :url',
    'edit_measure' => 'Modifier la dimension',
    'remove_measure' => 'Supprimer la dimension',
    'all_measures_total' => 'Total de toutes les dimensions',
    'finish_current_size' => 'Terminez d’abord la dimension ouverte.',
];
