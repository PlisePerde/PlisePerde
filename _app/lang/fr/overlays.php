<?php

declare(strict_types=1);

// Overlays and status components: tooltip, toggletip, popover, progress, steps, loading, tag, avatar, tree and structured list.
return [
    'toggletip' => ['label' => 'Plus d’informations'],
    'popover' => ['close' => 'Fermer'],
    'tag' => ['remove' => 'Supprimer :label'],
    'progress' => [
        'percent' => ':value %',
        'state' => ['success' => 'Terminé', 'error' => 'Échec'],
    ],
    'steps' => [
        'complete' => 'Terminé',
        'current' => 'Étape en cours',
        'incomplete' => 'Non terminé',
        'invalid' => 'Invalide',
        'disabled' => 'Désactivé',
    ],
    'loading' => ['active' => 'Chargement', 'finished' => 'Terminé', 'error' => 'Une erreur s’est produite', 'spinner' => 'Chargement'],
    'avatar' => [
        'status' => ['online' => 'En ligne', 'away' => 'Absent', 'busy' => 'Occupé', 'offline' => 'Hors ligne'],
        'more' => '+:count de plus',
        'group' => 'Groupe d’avatars',
    ],
    'structured' => ['select_row' => 'Sélectionner :row', 'select' => 'Sélectionner'],
];
