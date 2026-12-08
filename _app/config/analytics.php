<?php

declare(strict_types=1);

/**
 * Server-side analytics (KVG-11). The Meta access token is a setting (integrations.meta_capi_access_token), never configuration.
 */
return [
    'meta_capi' => [
        'graph_url' => (require __DIR__.'/meta.php')['graph_url'],
        'api_version' => (require __DIR__.'/meta.php')['graph_version'],
        'timeout_seconds' => 5,
        // The read-only connection test of the settings screen may take a little longer than an event.
        'check_timeout_seconds' => 10,
        // How long an order's event_id is remembered, so reloading the thank-you page never sends the purchase twice.
        'dedupe_days' => 7,
    ],

    // Real-user Core Web Vitals (T-4.8.03): the share of consenting visitors that report, 0-100.
    'rum' => [
        'sample_percent' => 10,
        'metrics' => ['LCP', 'CLS', 'INP', 'TTFB', 'FCP'],
        'max_value' => 600000,
        // The metrics the report page shows and where each one turns from good to poor (Google's Core Web Vitals limits). Times are
        // milliseconds; CLS is kept in thousandths (WebVitalsRecorder), so 100 stands for 0.1.
        'report_metrics' => ['LCP', 'INP', 'CLS'],
        'thresholds' => [
            'LCP' => ['good' => 2500, 'poor' => 4000],
            'INP' => ['good' => 200, 'poor' => 500],
            'CLS' => ['good' => 100, 'poor' => 250],
        ],
        'breakdown_rows' => 20,
    ],
];
