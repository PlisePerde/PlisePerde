<?php

declare(strict_types=1);

/**
 * Category listing (docs/05-storefront/listing-filters.md). Names of query parameters and their values live in lang/{locale}/listing.php (LST-06).
 */
return [
    // Seconds a category snapshot (items and facets) stays cached; saves of catalog records bump the "listing" cache version earlier.
    'cache_seconds' => 600,

    // Seconds the last good snapshot of a category is kept for the visitors who arrive while a new one is being built (ARC-01-0092).
    'stale_seconds' => 3600,

    // How many products a catalogue page lists before it links to the whole category (spec 085).
    'catalog_page_products' => 12,

    // How many products a service region page lists before it links to the models page, which lists every product (ADR-0824).
    'region_page_products' => 12,

    // Used while appearance.best_seller_period_days is undecided (Q-39).
    'best_seller_default_days' => 90,

    // "N stars and up" choices, best first.
    'rating_thresholds' => [4, 3],

    // The numbers of cards in a row a shopper may pick (ADR-0761); store/ds2-pages.css offers fewer on a small screen.
    'columns' => ['min' => 2, 'max' => 6],

    // The most pages one "show more" run is brought back to after Back or a reload.
    'max_restored_pages' => 20,

    'default_sort' => 'recommended',

    'sorts' => ['recommended', 'best_selling', 'newest', 'price_asc', 'price_desc', 'rating'],

    // Option facets: option group code_key(s) whose options become filter values. The colour filter is not one of them: it
    // reads the colours of products and fabric values, by family (ADR-0753).
    'facets' => [
        'mechanism' => ['groups' => ['mechanism']],
        'fabric' => ['groups' => ['fabric']],
        'mounting' => ['groups' => ['mounting']],
    ],

    // Every filter group a listing can show and its first default order (LST-19); `open` is the initial state of the group. The order
    // and visibility staff set live in appearance.listing_filters (seeded from this list, M129); a category may keep its own setup.
    // Keys are the facet names above plus "categories" (links to the other categories, LST-21), "light", "price", "availability",
    // "rating" and "size".
    'default_filters' => [
        ['key' => 'categories', 'open' => true],
        ['key' => 'color', 'open' => true],
        ['key' => 'light', 'open' => true],
        ['key' => 'mechanism', 'open' => true],
        ['key' => 'fabric', 'open' => true],
        ['key' => 'mounting', 'open' => true],
        ['key' => 'features', 'open' => true],
        ['key' => 'price', 'open' => true],
        ['key' => 'availability', 'open' => true],
        ['key' => 'rating', 'open' => true],
        ['key' => 'size', 'open' => false],
    ],

    // Values a filter group shows before "Show all" (LST-23); a picked value is never folded away.
    'folded_after' => 8,

    // Largest accepted number of digits in a price or size parameter.
    'max_digits' => 9,

    // Moving a category in the tree takes a lock so two moves cannot close a loop; a second move waits this many seconds for it.
    'category_move_lock_seconds' => 5,
    'max_size_cm' => 9999,
];
