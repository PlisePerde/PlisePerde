<?php

declare(strict_types=1);

return [
    'action' => 'Activate later',
    'when' => 'Takes effect at',
    'hint' => 'At that time the table goes into force with the same checks as activating by hand. If it cannot, it stays a draft and you are told.',
    'planned' => 'Planned activation',
    'cancel' => 'Remove plan',
    'scheduled' => 'The activation is planned.',
    'past' => 'Not planned: choose a future time; only a draft table can be planned.',
    'cancelled' => 'The planned activation was removed.',
    'failed' => 'The planned price table could not be activated: :table',
    'no_longer_allowed' => 'The account that planned it may no longer write prices.',
];
