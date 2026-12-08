<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Registry entry of the home page slider (spec 065 D, ADR-0742)
|--------------------------------------------------------------------------
|
| Same shape as the entries in config/design-system.php, with its prop descriptions and evidence beside it.
|
*/

return [
    'home-slider' => [
        'status' => 'stable',
        'since' => '2.2.0',
        'stable_since' => '2.2.0',
        'category' => 'Content',
        'anatomy' => ['controls', 'scroll-snap strip', 'slides', 'picture', 'heading', 'actions', 'dots', 'pause button'],
        'use_when' => 'The slider that opens the home page, drawn from the slider block of the home content.',
        'avoid_when' => 'A product gallery (use gallery) or a single static opening area (use hero).',
        'a11y' => 'Named region with the carousel role description, pause button, arrows, dots and keyboard; rotation waits on hover, focus and touch and stays off under reduced motion; the first slide may carry the one page heading.',
        'related' => ['hero', 'campaign-area', 'carousel'],
        'props' => [
            'slider' => 'The slides and the rotation settings of the home content.',
            'lead' => 'Whether the first slide carries the page heading.',
        ],
        'slots' => [],
        'no_long_specimen' => 'It is drawn from home content; the browser test checks long translated texts from 320 px.',
        'evidence' => [
            'test' => 'tests/Feature/Content/HomeSliderTest.php',
            'interaction' => 'tests/Browser/HomeSliderBrowserTest.php',
            'interaction_marker' => 'hero-slider',
            'consumer' => 'resources/views/store/home-blocks/slider.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
];
