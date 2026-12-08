<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | JavaScript translations (multilingual.md section 5, Q-22 interim answer)
    |--------------------------------------------------------------------------
    | Each browser component lists the language keys it needs. The layout selects only the keys of the components a
    | page uses and prints them as a `data-i18n` attribute on <body>; `resources/js/i18n.js` reads it through `t()`.
    */

    'components' => [
        'livewire-errors' => ['errors.401.title', 'errors.401.description', 'errors.419.title', 'errors.419.description', 'errors.500.title', 'errors.actions.refresh', 'storefront_states.offline'],
        'listing' => ['listing.update_failed'],
        'share' => ['store.pwa.link_copied', 'store.pwa.share_failed'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Components every storefront page loads
    |--------------------------------------------------------------------------
    */

    'default_components' => ['livewire-errors', 'listing', 'share'],
];
