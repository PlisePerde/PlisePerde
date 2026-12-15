<?php

declare(strict_types=1);

/*
 * Thresholds the admin forms and lists enforce (RB-054): one place instead of constants inside resource classes.
 */
return [
    'password' => [
        // Staff passwords (UserForm) and the first super admin (FirstSuperAdmin).
        'min_length' => 12,
    ],
    'tables' => [
        // Rows an admin table shows per page until the panel setting (general.admin_table_page_size) says otherwise (ADM-02).
        'default_page_size' => 25,
        // The sizes the "per page" menu of every admin and member table offers, next to the chosen one and "all".
        'page_sizes' => [10, 25, 50, 100],
    ],
    'offers' => [
        'summary_days' => 30,
        'search_limit' => 50,
        'min_discount_percent' => 1,
        'max_discount_percent' => 90,
    ],
    // Jobs one bulk start or finish moves at most.
    'production' => ['bulk_jobs' => 50],
    'stock_counts' => [
        // Rows offered at once when many materials of one kind are counted.
        'bulk_lines' => 100,
    ],
    'stock_movements' => [
        'export_rows' => 20000,
    ],
    'reports' => [
        // A line whose material margin is below this share (in basis points, 2000 = 20 %) is marked as low.
        'low_margin_bp' => 2000,
    ],
    'content' => [
        'preview_minutes' => 30,
        // Saved versions kept per page, post and the home page. WordPress keeps every revision by default and managed hosts cap it;
        // 30 covers weeks of editing without letting the table grow without bound (BN-02, BU-03).
        'revisions_kept' => 30,
    ],
    'address_report' => [
        'badge_cache_minutes' => 10,
    ],
    'invoices' => [
        'filter_choice_minutes' => 5,
        'uninvoiced_badge_seconds' => 60,
    ],
    'purchase_orders' => [
        'max_lines' => 50,
    ],
    'warranty' => [
        'max_months' => 240,
        // Months proposed in the warranty term form per component (IAD-61: motor 24 months).
        'default_months' => ['motor' => 24],
    ],
    'measurement' => [
        // Largest width or height the installation team may enter for a measured line, in millimetres.
        'max_mm' => 100000,
    ],
    'products' => [
        'max_lead_days' => 365,
        'max_tolerance_mm' => 100,
    ],
    'customer' => [
        // The newest events the single timeline of the customer page shows (V-02).
        'timeline_rows' => 100,
    ],
    'returns' => [
        'max_replacement_lines' => 10,
        // How long a thumbnail address of an evidence photo stays valid.
        'photo_url_minutes' => 10,
    ],

    // How long the address that opens a bank transfer receipt in the panel stays valid.
    'bank_transfer' => ['receipt_url_minutes' => 10],

    // How often an open admin page asks whether a new order or bank transfer report came in, to ring the sales bell.
    'sales_bell' => ['poll_seconds' => 15],

    // A product question waiting longer than this is shown as late.
    'questions' => ['answer_target_hours' => 24],

    // An open service request older than this many days is shown as late; thumbnails stay reachable for a few minutes.
    'service' => ['target_days' => 3, 'photo_url_minutes' => 10],

    // Bulk price: preview rows per page and lines shown in the detail of a past change.
    'bulk_price' => ['preview_page' => 100, 'history_detail_rows' => 200],

    // The sidebar search lists at most this many menu links above the record results.
    'menu' => [
        'search_results' => 8,
    ],
];
