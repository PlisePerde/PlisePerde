<?php

declare(strict_types=1);

return [
    /** Cookie that keeps the region the visitor chose; mandatory cookie, thirty days (BLG-07). */
    'cookie' => 'region',

    'cookie_minutes' => 43200,

    /** Request header the CDN fills with the visitor's country (Q-30: Cloudflare). */
    'ip_country_header' => 'CF-IPCountry',

    /** Values the CDN sends when it does not know the country (XX) or the visitor uses Tor (T1). */
    'ip_country_unknown' => ['XX', 'T1'],

    /*
     * The country header is read only when the TCP peer of the request (REMOTE_ADDR, which a client cannot forge) is inside one
     * of these ranges; anyone reaching the origin directly could otherwise send a made-up header (ADR 0090). Defaults are the
     * published Cloudflare ranges plus private/loopback ranges for a reverse proxy on the same host; override with
     * REGIONS_TRUSTED_PROXIES (comma separated CIDRs) when the CDN changes. An empty list ignores the header.
     */
    'ip_country_trusted_ranges' => array_values(array_filter(array_map(trim(...), explode(',', (string) env(
        'REGIONS_TRUSTED_PROXIES',
        '127.0.0.0/8,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,::1/128,fc00::/7,'
        .'173.245.48.0/20,103.21.244.0/22,103.22.200.0/22,103.31.4.0/22,141.101.64.0/18,108.162.192.0/18,190.93.240.0/20,188.114.96.0/20,'
        .'197.234.240.0/22,198.41.128.0/17,162.158.0.0/15,104.16.0.0/13,104.24.0.0/14,172.64.0.0/13,131.0.72.0/22,'
        .'2400:cb00::/32,2606:4700::/32,2803:f800::/32,2405:b500::/32,2405:8100::/32,2a06:98c0::/29,2c0f:f248::/32',
    ))))),
];
