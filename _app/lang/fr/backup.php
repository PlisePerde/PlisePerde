<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'Échec de la sauvegarde : :type',
        'unhealthy' => 'Le contrôle des sauvegardes a détecté des problèmes',
    ],
    'page' => [
        'title' => 'Sauvegardes',
        'type' => 'Type',
        'types' => [
            'db' => 'Base de données',
            'files' => 'Fichiers',
            'full' => 'Complète',
        ],
        'last_backup' => 'Dernière sauvegarde',
        'age_hours' => 'Âge (heures)',
        'size' => 'Taille',
        'destination' => 'Destination',
        'status' => 'Statut',
        'healthy' => 'Correcte',
        'problem' => 'Problème',
        'none' => 'Aucune sauvegarde',
        'issues' => 'Problèmes',
        'warnings' => 'Avertissements',
        'run' => 'Sauvegarder maintenant : :type',
        'confirm' => 'Cette sauvegarde sera mise en file d’attente. Continuer ?',
        'started' => 'La sauvegarde a été mise en file d’attente.',
        'password_missing' => 'Le mot de passe de l’archive de sauvegarde n’est pas défini et les sauvegardes non chiffrées sont refusées. Définissez d’abord un mot de passe dans Paramètres > Sauvegarde.',
        'help' => 'Les archives sont chiffrées et ne peuvent pas être téléchargées depuis le panneau ; la restauration se fait en ligne de commande.',
    ],
    'health' => [
        'offsite_missing' => 'Seule la destination locale est configurée ; une destination externe est requise.',
        'restore_stale' => 'Aucun test de restauration réussi au cours des :days derniers jours.',
        'drive_off' => 'La copie Google Drive est désactivée (Réglages > Sauvegarde).',
        'drive_unconfigured' => 'La copie Google Drive n’est pas configurée : saisissez l’identifiant du dossier et la clé du compte dans Réglages > Sauvegarde.',
        'drive_last_upload' => 'dernier envoi :at',
        'drive_no_upload' => 'aucun envoi pour l’instant',
        'stale' => 'l’archive la plus récente date de :hours h (limite :limit h)',
        'size' => 'l’archive la plus récente s’écarte de :deviation % de la moyenne récente',
        'quota' => 'les archives utilisent :percent % du quota',
    ],
];
