<?php

declare(strict_types=1);

/** The About page (ADR-0854): the words around the facts that App\Services\Store\AboutSheet reads from the settings and the catalogue. */
return [
    'statement' => 'Chaque fenêtre est unique. Chaque store aussi.',
    'lead' => 'Le prix à l\'écran avant la commande, le tissu en main avant la décision.',
    'years' => ':count ans de fabrication sur mesure',
    'figures' => [
        'models' => 'Modèles de store plissé',
        'colours' => 'Coloris de tissu',
        'provinces' => 'Provinces desservies à domicile',
        'reviews' => 'Avis clients',
    ],
    'sheet' => [
        'brand' => 'Marque',
        'company' => 'Raison sociale',
        'founded' => 'Année de création',
        'address' => 'Adresse de la boutique',
        'phone' => 'Téléphone',
        'email' => 'E-mail',
        'author' => 'Auteur des guides',
    ],
    'promises' => [
        'measure' => ['title' => 'Responsabilité de la prise de mesures', 'text' => 'La façon de mesurer et la responsabilité des mesures sont écrites noir sur blanc.'],
        'delivery' => ['title' => 'Conditions de livraison', 'text' => 'Le délai de fabrication et les conditions d\'envoi se lisent à l\'avance. Si l\'atelier a de la place, une commande confirmée avant {order_cutoff} entre dans le planning du jour.'],
        'return' => ['title' => 'Retours et rétractation', 'text' => 'La limite du droit de rétractation pour les produits sur mesure et la marche à suivre pour un retour sont expliquées clairement.'],
        'warranty' => ['title' => 'Garantie', 'text' => 'L\'étendue de la garantie et les démarches à suivre sont décrites dans un texte à part.'],
        'privacy' => ['title' => 'Données personnelles', 'text' => 'Pourquoi et comment vos données sont traitées, la notice de confidentialité l\'explique.'],
        'seller' => ['title' => 'Informations sur le vendeur', 'text' => 'La dénomination et les coordonnées du vendeur sont publiées ouvertement.'],
    ],
    'figures_title' => 'Plise Perde en chiffres',
    'sheet_title' => 'Fiche de l\'entreprise',
    'steps_title' => 'De la mesure à la fenêtre',
    'steps_intro' => 'Trois étapes, un seul interlocuteur : mesure, tissu, pose.',
    'promises_title' => 'Garanties et transparence',
    'promises_intro' => 'Le texte écrit de chaque engagement se consulte avant la commande.',
    'visit_title' => 'Passez à la boutique',
    'visit_text' => 'Voyez les tissus sur place et parlez de vos mesures de vive voix.',
    'visit_appointment' => 'Prendre rendez-vous',
    'visit_whatsapp' => 'Écrire sur WhatsApp',
    'visit_directions' => 'Itinéraire',
    'visit_hours' => 'Horaires d\'ouverture',
    'visit_address' => 'Adresse',
];
