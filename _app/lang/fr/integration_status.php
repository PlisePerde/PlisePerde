<?php

declare(strict_types=1);

/*
| Integration status cards (ICR-70).
*/

return [
    'e_invoice_elsewhere' => 'Le pilote et les identifiants de facturation électronique se modifient uniquement sur la page de facturation électronique.',
    'open_e_invoice' => 'Ouvrir la page de facturation électronique',
    'instagram' => [
        'title' => 'Flux Instagram',
        'state' => 'État',
        'last_success' => 'Dernière récupération réussie',
        'last_error' => 'Dernière erreur',
        'states' => [
            'not_connected' => 'Non connecté',
            'connected' => 'Connecté',
            'expired' => 'Le jeton d’accès a expiré',
            'error' => 'Erreur ; le flux est affiché vide',
            'pending' => 'Pas encore récupéré ; la première récupération est en attente',
        ],
    ],
];
