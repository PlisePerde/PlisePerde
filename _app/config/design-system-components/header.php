<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Registry entries of the header previews (spec 065 B, ADR-0740)
|--------------------------------------------------------------------------
|
| Same shape as the entries in config/design-system.php, with their prop descriptions and evidence beside them.
|
*/

$proof = static fn (): array => [
    'test' => 'tests/Feature/Storefront/HeaderPreviewTest.php',
    'consumer' => 'resources/views/components/store/header.blade.php',
    'reviewed' => '2026-12-05',
];

return [
    'account-links' => [
        'status' => 'stable',
        'since' => '2.2.0',
        'stable_since' => '2.2.0',
        'category' => 'Navigation',
        'anatomy' => ['sign-in button', 'register button', 'forgotten password link'],
        'use_when' => 'The ways into an account for a visitor who is not signed in, in the header account menu.',
        'avoid_when' => 'A signed-in visitor (the account-menu island lists the customer panel navigation).',
        'a11y' => 'Real links with 44px targets in reading order; no personal data, so it may be cached.',
        'related' => ['header', 'header-flyout'],
        'no_long_specimen' => 'Three fixed translated labels in a panel that wraps; the browser check at 200% text covers it.',
        'evidence' => $proof(),
    ],
    'header-flyout' => [
        'status' => 'stable',
        'since' => '2.2.0',
        'stable_since' => '2.2.0',
        'category' => 'Navigation',
        'anatomy' => ['trigger', 'panel', 'scrolling surface'],
        'use_when' => 'A short preview under a header icon: cart, favourites or the account menu.',
        'avoid_when' => 'A blocking task (use dialog) or a panel that must open on a touch screen from a link that already leads to the same list.',
        'a11y' => 'The trigger carries aria-controls and aria-expanded; focus opens it, arrow down moves into it, Escape and a press outside close it; the panel is a named group.',
        'related' => ['header', 'popover'],
        'props' => [
            'name' => 'Which panel it is; names its id and the opening event.',
            'label' => 'Accessible name of the panel, already translated.',
            'tapOpens' => 'The first tap on a touch screen opens the panel instead of following the trigger.',
            'pressOpens' => 'Every press opens the panel, for a trigger that leads nowhere (the notification bell).',
            'width' => 'wide or narrow.',
        ],
        'slots' => [
            'default' => 'Content of the panel.',
            'trigger' => 'The icon link or button, with data-flyout-trigger.',
        ],
        'no_long_specimen' => 'It is a shell around its content; the browser check at 200% text covers it.',
        'evidence' => $proof(),
    ],
];
