<?php

declare(strict_types=1);

return [
    'title' => 'Segments de clients',
    'name' => 'Nom',
    'code' => 'Code',
    'match_mode' => 'Correspondance',
    'modes' => ['all' => 'Toutes les règles', 'any' => 'Une règle au moins'],
    'active' => 'Actif',
    'rules' => 'Règles',
    'add_rule' => 'Ajouter une règle',
    'metric' => 'Critère',
    'metrics' => [
        'first_order' => 'Premier achat (1 = aucune commande)',
        'order_count' => 'Nombre de commandes',
        'total_spent_minor' => 'Total dépensé (:currency, TVA comprise)',
        'last_order_days_ago' => 'Jours depuis la dernière commande',
        'customer_group' => 'Groupe de clients',
        'has_consent' => 'Consentement e-mail (1 = oui)',
    ],
    'operator' => 'Opérateur',
    'operators' => ['eq' => 'Égal à', 'gte' => 'Au moins', 'lte' => 'Au plus'],
    'value' => 'Valeur',
    'customer_group' => 'Groupe de clients',
    'window_days' => 'Derniers jours (vide : toute la période)',
    'members' => 'Membres',
    'last_computed' => 'Dernier calcul',
    'recompute' => 'Recalculer',
    'recomputed' => '[0,1] :count client est dans le segment.|[2,*] :count clients sont dans le segment.',
];
