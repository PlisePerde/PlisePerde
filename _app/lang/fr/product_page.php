<?php

declare(strict_types=1);

return [
    'badge' => ['made_to_measure' => 'Sur mesure', 'made_to_measure_hint' => 'Fabriqué aux dimensions de votre fenêtre ; les produits sur mesure sont exclus du droit de rétractation.', 'new' => 'Nouveau'],
    'sku' => 'Référence',
    'tabs' => [
        'label' => 'Informations produit',
        'description' => 'Description',
        'specs' => 'Caractéristiques',
        'description_heading' => 'Présentation : :name',
        'specs_heading' => 'Caractéristiques techniques : :name',
        'reviews' => 'Avis',
        'questions' => 'Questions',
    ],
    'shell' => [
        'open_menu' => 'Ouvrir le menu',
        'menu' => 'Menu',
        'whatsapp' => 'Écrivez-nous sur WhatsApp',
    ],
    'warranty' => [
        'title' => 'Garantie',
        'months' => '{1} :count mois|[2,*] :count mois',
        'unit' => '{1} mois|[2,*] mois',
        'components' => ['motor' => 'Moteur', 'mechanism' => 'Mécanisme', 'fabric' => 'Tissu', 'profile' => 'Profilé'],
    ],
    // The short names the page prints for two of the facts; the long names above stay in the mirrors and the panel.
    'facts_short' => [
        'hs_code' => 'SH',
        'gtin' => 'GTIN',
        'mpn' => 'MPN',
    ],
    'facts' => [
        'origin' => 'Origine',
        'material' => 'Matière',
        'availability' => 'Stock',
        'warranty' => 'Garantie',
        'weight' => 'Poids du colis',
        'package' => 'Dimensions du colis',
        'hs_code' => 'Code SH',
        'tags' => 'Mots-clés',
        'at_size' => '(à :size)',
        'gtin' => 'Code-barres (GTIN/EAN)',
        'mpn' => 'Référence fabricant (MPN)',
        'in_stock' => 'En stock',
        'low_stock' => 'Stock limité',
        'out_of_stock' => 'Rupture de stock',
        'rating' => ':average (:count avis)',
        'rating_count' => '(:count avis)',
        'rating_photos' => 'Avis avec photos disponibles',
        'rating_label' => 'Note des clients',
    ],
    'dispatch' => [
        'text' => 'Si vous commandez aujourd’hui, le colis est remis au transporteur le :date.',
        'load' => 'Charge de production : :state',
        'states' => ['low' => 'Faible', 'busy' => 'Élevée', 'overloaded' => 'Très élevée ; des retards sont possibles'],
    ],
];
