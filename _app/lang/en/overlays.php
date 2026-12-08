<?php

declare(strict_types=1);

// Overlays and status components: tooltip, toggletip, popover, progress, steps, loading, tag, avatar, tree and structured list.
return [
    'toggletip' => ['label' => 'More information'],
    'popover' => ['close' => 'Close'],
    'tag' => ['remove' => 'Remove :label'],
    'progress' => [
        'percent' => ':value%',
        'state' => ['success' => 'Complete', 'error' => 'Failed'],
    ],
    'steps' => [
        'complete' => 'Complete',
        'current' => 'Current',
        'incomplete' => 'Incomplete',
        'invalid' => 'Invalid',
        'disabled' => 'Disabled',
    ],
    'loading' => ['active' => 'Loading', 'finished' => 'Done', 'error' => 'Something went wrong', 'spinner' => 'Loading'],
    'avatar' => [
        'status' => ['online' => 'Online', 'away' => 'Away', 'busy' => 'Busy', 'offline' => 'Offline'],
        'more' => '+:count more',
        'group' => 'Avatar group',
    ],
    'structured' => ['select_row' => 'Select :row', 'select' => 'Select'],
];
