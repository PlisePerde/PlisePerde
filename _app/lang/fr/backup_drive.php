<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'La sauvegarde Google Drive n’a pas pu être envoyée',
    ],
    'page' => [
        'heading' => 'Google Drive',
        'status' => 'État',
        'states' => [
            'disabled' => 'Désactivé',
            'not_configured' => 'Non configuré',
            'failed' => 'Dernier envoi échoué',
            'ready' => 'Prêt',
        ],
        'last_success' => 'Dernier envoi réussi',
        'file' => 'Fichier',
        'last_attempt' => 'Dernière tentative',
        'last_error' => 'Dernière erreur (message technique)',
        'next_upload' => 'Prochain envoi',
        'now' => 'Maintenant',
        'never' => 'Pas encore envoyé',
        'interval' => 'Intervalle d’envoi',
        'interval_days' => '[0,1] :days jour|[2,*] :days jours',
        'send' => 'Envoyer vers Drive maintenant',
        'confirm' => 'La sauvegarde complète la plus récente sera envoyée vers Google Drive ; s’il n’existe pas de sauvegarde complète récente, une nouvelle est d’abord créée. Continuer ?',
        'started' => 'L’envoi vers Google Drive a été mis en file d’attente.',
        'help' => 'L’identifiant du dossier et la clé du compte sont conservés chiffrés dans Paramètres > Sauvegarde et ne sont pas affichés ici.',
    ],
];
