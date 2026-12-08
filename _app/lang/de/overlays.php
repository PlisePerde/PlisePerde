<?php

declare(strict_types=1);

// Overlays and status components: tooltip, toggletip, popover, progress, steps, loading, tag, avatar, tree and structured list.
return [
    'toggletip' => ['label' => 'Weitere Informationen'],
    'popover' => ['close' => 'Schließen'],
    'tag' => ['remove' => ':label entfernen'],
    'progress' => [
        'percent' => ':value %',
        'state' => ['success' => 'Abgeschlossen', 'error' => 'Fehlgeschlagen'],
    ],
    'steps' => [
        'complete' => 'Abgeschlossen',
        'current' => 'Aktueller Schritt',
        'incomplete' => 'Nicht abgeschlossen',
        'invalid' => 'Ungültig',
        'disabled' => 'Deaktiviert',
    ],
    'loading' => ['active' => 'Wird geladen', 'finished' => 'Fertig', 'error' => 'Etwas ist schiefgelaufen', 'spinner' => 'Wird geladen'],
    'avatar' => [
        'status' => ['online' => 'Online', 'away' => 'Abwesend', 'busy' => 'Beschäftigt', 'offline' => 'Offline'],
        'more' => '+:count weitere',
        'group' => 'Avatar-Gruppe',
    ],
    'structured' => ['select_row' => ':row auswählen', 'select' => 'Auswählen'],
];
