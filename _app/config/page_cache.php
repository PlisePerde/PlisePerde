<?php

declare(strict_types=1);

/**
 * Full-page cache for visitors without a session identity (CRW-16, CRW-17, ONB-05…ONB-10; docs/02-architecture/caching-performance.md section 4).
 */
return [
    'enabled' => filter_var(env('PAGE_CACHE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    // Pages `pages:warm` asks at the same time; small, the shop shares its server with the visitors.
    'warm_concurrency' => 2,

    // Seconds one request of `pages:warm` may take (a cold page renders in about a second or two).
    'warm_timeout_seconds' => 30,

    // `pages:warm --when-due`: a change of content, price or stock orphans every stored page; they are asked for again this many minutes
    // after the last run began at the earliest, and without a change once in `warm_full_minutes`.
    'warm_gap_minutes' => 10,
    'warm_full_minutes' => 60,

    // Safety net only: content changes orphan entries earlier by bumping a cache version.
    'ttl_seconds' => 86400,

    // Route names (Str::is patterns) whose guest HTML may be cached. Cart, checkout, order, search, account and every POST stay out (ONB-07).
    'routes' => ['home', 'home.locale', 'content', 'legal.*', 'blog', 'blog.*', 'store.reviews', 'store.reviews.*'],

    // Cache version groups a key embeds; bumping any one of them orphans every page (ONB-08).
    'version_groups' => ['page', 'listing', 'locales', 'menu', 'price'],

    // Tracking parameters that never change the page and never reach the key. Besides these, only the page number and the sort order of the
    // page's language may be in a cached address (PageCacheQuery); any other name bypasses the cache.
    // `srsltid` comes with every Merchant Center listing in the search results, the `gad_`, `gbraid` and `wbraid` names with Google Ads.
    'ignored_query' => [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id', 'utm_source_platform', 'utm_creative_format', 'utm_marketing_tactic',
        'gclid', 'gclsrc', 'dclid', 'gbraid', 'wbraid', 'gad_source', 'gad_campaignid', 'srsltid', '_gl',
        'fbclid', 'igshid', 'igsh', 'msclkid', 'ttclid', 'twclid', 'yclid', 'epik', 'mc_cid', 'mc_eid',
    ],

    // Response headers kept with the body; everything else (cookies, CSP nonce header) is rebuilt per request.
    'stored_headers' => ['Content-Type', 'Content-Language', 'Link', 'X-Robots-Tag'],

    // Stand-ins written into stored HTML for the two per-request values, replaced again when a copy is served (CRW-17).
    'placeholders' => ['nonce' => '%%page-cache-nonce%%', 'csrf' => '%%page-cache-csrf%%'],
];
