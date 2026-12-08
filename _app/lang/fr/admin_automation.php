<?php

declare(strict_types=1);

return [
    'title' => 'Automatisations',
    'automation' => 'Automatisation',
    'kind' => 'Type',
    'channels' => 'Canaux',
    'status' => 'État',
    'stats' => ':days derniers jours (envoyés / ignorés / échecs)',
    'switch_on' => 'Activer',
    'switch_off' => 'Désactiver',
    'switched_on' => 'Automatisation activée.',
    'switched_off' => 'Automatisation désactivée ; les étapes en attente ont été annulées.',
    'send_test' => 'Envoyer un test',
    'send_test_help' => 'L’e-mail de test part uniquement vers votre propre adresse et n’est pas compté dans les statistiques.',
    'test_sent' => 'E-mail de test envoyé à :address.',
    'language' => 'Langue',
    'kinds' => [
        'transactional' => 'Transactionnel',
        'commercial' => 'Commercial',
        'internal' => 'Alerte interne',
    ],
    'ch' => [
        'email' => 'E-mail',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'panel' => 'Panneau',
    ],
    'name' => [
        'abandoned_cart' => 'Panier abandonné',
        'review_invite' => 'Invitation à un avis',
        'back_in_stock' => 'Retour en stock',
        'low_stock' => 'Alerte de stock bas',
        'bank_transfer_reminder' => 'Rappel de virement',
    ],
    'back_in_stock_mismatch' => 'L’automatisation est active, mais les boutons sont masqués ici : :areas.',
    'areas' => [
        'product_slider' => 'carrousels de produits',
        'product_card' => 'fiche produit',
        'category' => 'catégorie',
        'search' => 'résultats de recherche',
    ],
];
