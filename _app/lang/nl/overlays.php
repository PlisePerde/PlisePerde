<?php

declare(strict_types=1);

// Overlays and status components: tooltip, toggletip, popover, progress, steps, loading, tag, avatar, tree and structured list.
return [
    'toggletip' => ['label' => 'Meer informatie'],
    'popover' => ['close' => 'Sluiten'],
    'tag' => ['remove' => ':label verwijderen'],
    'progress' => [
        'percent' => ':value%',
        'state' => ['success' => 'Voltooid', 'error' => 'Mislukt'],
    ],
    'steps' => [
        'complete' => 'Voltooid',
        'current' => 'Huidige stap',
        'incomplete' => 'Niet voltooid',
        'invalid' => 'Ongeldig',
        'disabled' => 'Uitgeschakeld',
    ],
    'loading' => ['active' => 'Laden', 'finished' => 'Klaar', 'error' => 'Er is iets misgegaan', 'spinner' => 'Laden'],
    'avatar' => [
        'status' => ['online' => 'Online', 'away' => 'Afwezig', 'busy' => 'Bezet', 'offline' => 'Offline'],
        'more' => '+:count meer',
        'group' => 'Avatargroep',
    ],
    'structured' => ['select_row' => ':row selecteren', 'select' => 'Selecteren'],
];
