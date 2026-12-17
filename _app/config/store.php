<?php

declare(strict_types=1);

return [
    /**
     * Cancel, return and service requests on the order page. Off while the shop handles these by phone and WhatsApp; the
     * panels, their actions and the admin screens stay in place, so turning this on brings them back unchanged.
     */
    'order_page_requests' => false,

    /** Browser chrome colour; must equal the primary-600 token in resources/css/app.css (DS-07). */
    'theme_color' => '#83bd81',

    /*
    | The primary palette of both Filament panels (DS-07). Shades 50, 600 and 700 are the storefront's `@theme --color-primary-*`
    | tokens in resources/css/app.css; `ThemeColourTest` keeps the two equal.
    */
    'primary_palette' => [
        50 => '#f6faf6',
        100 => '#ecf5ec',
        200 => '#dceddc',
        300 => '#c3dfc3',
        400 => '#a9d1a8',
        500 => '#93c691',
        600 => '#83bd81',
        700 => '#6d9d6b',
        800 => '#598158',
        900 => '#476646',
        950 => '#2d402c',
    ],
    'background_color' => '#ffffff',

    /** The vendor key of the `$extensions` in the design token export (DTCG): fixed, so it does not change with the domain. */
    'design_token_vendor' => 'storefront.design-tokens',

    /** The "type a district" box of the address forms: the shortest searched text and the most suggestions (İstanbul has 39 districts). */
    'place_search' => ['min_length' => 2, 'limit' => 40],

    /**
     * Repeated icon drawings of a storefront page are written once in a hidden sprite and runs of white space are shortened, so the
     * page weighs less while drawing the same (ADR-0824). Off sends the markup exactly as the views wrote it.
     */
    'compact_markup' => filter_var(env('STORE_COMPACT_MARKUP', true), FILTER_VALIDATE_BOOLEAN),

    /** How many products a visitor can put side by side (docs/specs/063-product-compare-quick-view). */
    'compare_limit' => 4,

    /** The page types whose product cards offer quick view and comparison; the shared layout gives them the panel and the bar. */
    'compare_page_types' => ['home', 'category', 'search', 'product', 'favorites', 'finder'],

    /*
    | The header previews of cart, favourites and account (spec 065 B): how many lines a preview lists, and how long a mouse
    | rests on an icon before it opens and may leave it before it closes, so a passing pointer never makes it flicker.
    */
    'header_preview' => ['limit' => 5, 'open_delay_ms' => 150, 'close_delay_ms' => 300],

    /** The language, currency and country menu of the top bar (spec 099): the countries it lists before "show all", in this order; the chosen country always comes first. */
    'locale_menu' => ['countries' => ['TR', 'DE', 'NL', 'FR', 'US']],

    /** The header bell: how many notifications its panel lists, when the badge stops counting, how often the count is read. */
    'notifications' => ['limit' => 10, 'badge_cap' => 99, 'poll_seconds' => 30],

    /** The footer hours say "closing" or "opening" when the shop shuts or opens within this many minutes. */
    'hours_soon_minutes' => 60,

    /** Default Retry-After for 429 and 503 responses when none is given (ERR-13). */
    'retry_after_seconds' => 3600,

    /** The customer panel's own addresses (sign-in, account, orders) come from `urls.customer_panel` through CustomerPanelPaths. */
    'home_path' => '/',

    /** A product carries the "new" badge for this many days after it is published. */

    /** Prefix and digit count of the return shipping code the customer shows at the carrier (returns-warranty.md §2). */
    'return_shipping_code_prefix' => 'IK',
    'return_shipping_code_digits' => 10,
];
