<?php

declare(strict_types=1);

return [
    'instagram' => [
        // Meta Graph API: GET {base_url}/{version}/{ig-user-id}/media (permissions instagram_basic, pages_read_engagement).
        'base_url' => (require __DIR__.'/meta.php')['graph_url'],
        'api_version' => (require __DIR__.'/meta.php')['graph_version'],
        'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
        'timeout_seconds' => 10,
        // Error code the Graph API uses for an invalid or expired access token.
        'expired_token_code' => 190,
    ],

    // Posts kept in the cache per refresh; every page reads a slice of them.
    'fetch_limit' => 24,
    'home_strip_count' => 6,
    'page_count' => 24,

    // How long a failed read is remembered, so a broken connection is not retried on every page view.
    'failure_cache_minutes' => 5,

    // Image hosts the storefront may load post images from (Content-Security-Policy img-src).
    'image_hosts' => ['https://*.cdninstagram.com', 'https://*.fbcdn.net'],

    // Hosts a post link may point to.
    'permalink_hosts' => ['instagram.com', 'www.instagram.com'],
];
