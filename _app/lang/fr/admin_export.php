<?php

declare(strict_types=1);

return [
    'password' => 'Votre mot de passe',
    'password_help' => 'Cet export contient des données personnelles ou sensibles ; saisissez votre mot de passe pour continuer.',
    'ready' => 'Export prêt : :file. Téléchargez-le depuis la page d’export comptable.',
    'failed' => 'L’export n’a pas pu être généré : :file. Veuillez réessayer avec une période plus courte.',
    'queued' => 'La période est longue : le fichier est préparé en arrière-plan et vous serez averti.',
    'ready_files' => 'Fichiers prêts',
    'download_file' => 'Télécharger',
    'expires' => 'Téléchargeable jusqu’au',
    'refund_excess' => 'Rembourser le solde inutilisé sur la carte',
    'excess_refunded' => 'Le solde inutilisé a été remboursé sur la carte.',
    'sheet_headers' => [
        'bulk_price' => [
            'target_type' => 'Type de cible',
            'target_id' => 'N° de cible',
            'product' => 'Produit',
            'item' => 'Article',
            'current_price' => 'Prix actuel',
            'new_price' => 'Nouveau prix',
        ],
        'materials' => [
            'code' => 'Code matière',
            'name' => 'Nom de la matière',
            'kind' => 'Type',
            'unit' => 'Unité',
            'waste_percent' => 'Pourcentage de chute',
        ],
    ],
];
