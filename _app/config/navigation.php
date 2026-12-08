<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Storefront link navigation (docs/05-storefront/mobile-pwa.md PWA-10, PWA-11; page-map.md PM-14;
| docs/02-architecture/caching-performance.md ONB-03, ONB-04)
|--------------------------------------------------------------------------
| Internal storefront links render with "wire:navigate.hover": the page swaps without a reload and is prefetched on
| hover, focus or touch start. Links into the areas below render as plain links: they are never prefetched (side
| effects, stale cart/order state) and always load as a full page.
*/

return [

    // Livewire modifier string rendered on prefetchable links.
    'prefetch_attribute' => 'wire:navigate.hover',

    'no_prefetch' => [
        // Page keys of config/store_pages.php; every language slug of each page is excluded.
        'store_pages' => ['cart', 'checkout', 'order.thanks', 'order.lookup', 'card.payment', 'cookie.preferences'],

        // Route name prefixes whose first URI segments are excluded: the customer panel (account, orders, sign-in,
        // sign-up, sign-out …) and the admin panel. Read from the route table so new panel pages are covered.
        'route_name_prefixes' => ['filament.customer.', 'filament.customer-', 'filament.admin.'],
    ],
];
