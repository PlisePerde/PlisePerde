<?php

declare(strict_types=1);

return [
    // Default length of the dashboard date range, in days (docs/06-panels/blueprints/admin-dashboard-widgets.md §5).
    'default_range_days' => 30,

    // How far ahead the "upcoming appointments" widget looks, in days (K-10).
    'appointments_horizon_days' => 7,

    // After how many hours the stored SMS balance snapshot is shown as stale (K-03).
    'sms_stale_hours' => 3,

    // After how many minutes the stored `ops:health` result is shown as stale (it runs every five minutes).
    'health_stale_minutes' => 15,

    // Seconds the heavier widget figures are cached for.
    'cache_seconds' => [
        'sales' => 60,
        'backup' => 300,
        'abandoned' => 300,
        'chart' => 60,
    ],

    // The most bars a ranking chart draws (the rest stays in the table beside it).
    'chart_bar_limit' => 10,

    // How many days back the small chart above a list screen (orders, stock, customers ...) looks.
    'list_chart_days' => 30,

    // Colours of the chart widgets: the categorical series in a fixed order (the dataviz reference palette; never cycled), the
    // neutral colour of the folded "other" category, and the gap line between doughnut slices. Chart.js draws on a canvas, which
    // cannot read CSS variables (no-hardcode.md section 4).
    'chart_colors' => [
        'series' => ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17'],
        'other' => '#9c9c9c',
        'separator' => '#ffffff',
    ],
];
