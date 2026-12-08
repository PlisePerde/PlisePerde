<?php

declare(strict_types=1);

/*
 * Search engine crawlers that are recognised by DNS, never by their user agent alone (crawl-performance.md CRW-11). A request
 * counts when the address resolves back to a host under one of the suffixes and that host resolves to the same address again.
 */
return [
    'verified' => [
        'google' => ['agent' => '/googlebot|google-inspectiontool|storebot-google/i', 'host_suffixes' => ['.googlebot.com', '.google.com']],
        'bing' => ['agent' => '/bingbot|adidxbot|bingpreview/i', 'host_suffixes' => ['.search.msn.com']],
    ],

    // How long the answer for one address is remembered, so DNS is asked once and not on every request.
    'verification_cache_seconds' => 86400,

    // Requests a minute per address a verified crawler may make on a rate limited page it reads (the product feed); everybody
    // else has the `merchant_feed` limit of `security.rate_limits`.
    'verified_requests_per_minute' => 600,
];
