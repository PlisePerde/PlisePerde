<?php

declare(strict_types=1);

/*
| Menu constants (docs/06-panels/blueprints/admin-menu.md). Business content lives in the menus tables.
*/
return [

    // Named storefront routes a menu item may point at; non-default languages use the same name with ".en" (all non-Turkish
    // storefront routes are registered under that suffix).
    'routes' => ['home', 'search', 'blog', 'cart', 'favorites', 'order.lookup', 'dealer.application', 'contact', 'store.reviews', 'finder', 'samples', 'appointment.request', 'site-map'],

    // Heroicons that the mobile tab bar understands (inline SVG names of the storefront icon component).
    'tab_icons' => ['home', 'squares-2x2', 'shopping-bag', 'user', 'magnifying-glass', 'heart'],

    // The tab bar shows the cart badge on the item that points at this route.
    'cart_route' => 'cart',

    // The bottom tab bar holds exactly five tabs (PWA-02).
    'mobile_tab_limit' => 5,

    // How many root categories the header shows while no header menu is saved.
    'header_category_limit' => 8,

    // Deepest allowed nesting (top level counts as 1).
    'max_depth' => 2,
];
