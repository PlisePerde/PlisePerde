<?php

declare(strict_types=1);

/*
 * Bounds the settings form enforces: a floor the law sets (ADR 0150) or a ceiling while a feature is not offered. Key = group, then property.
 * `catalog.price_history_days`: the "lowest price of the last 30 days" notice is a legal threshold (campaigns.md KMP-46...KMP-50), so the
 * window can be longer but never shorter than the legal period; the price readers apply the same floor to a stored lower value.
 */
return [
    'catalog' => [
        'price_history_days' => ['min' => 30],
        // Lengths are stored as whole millimetres, so a centimetre field can keep at most one decimal (DimensionParser).
        'dimension_input_decimals' => ['min' => 0, 'max' => 1],
    ],
    // ODM-36 is not offered at launch (the order total has no cash-on-delivery fee term, ck_orders_total), so the fee stays 0 until the
    // contract gains one; a higher value would be stored and never charged.
    'payments' => [
        'bank_transfer_timeout_hours' => ['min' => 1],
        'receipt_max_kilobytes' => ['min' => 1],
        'receipt_review_hours' => ['min' => 1],
        'card_reservation_minutes' => ['min' => 1],
        'reconcile_unknown_minutes' => ['min' => 1],
        'unknown_max_attempts' => ['min' => 1],
        'installment_cache_minutes' => ['min' => 1],
        'cash_on_delivery_confirmation_hours' => ['min' => 1],
        'cash_on_delivery_fee_minor' => ['max' => 0],
        'bank_transfer_deposit_percent' => ['min' => 1, 'max' => 99],
    ],
    // Durations, counts and sizes that make no sense at zero. Every other whole-number setting may not be negative (the default floor).
    'pricing' => [
        'max_quantity' => ['min' => 1],
        // FYT-17: a step above 50 cm or a flat-price area above 5 m² would price ordinary windows as far larger ones.
        'size_step_mm' => ['min' => 1, 'max' => 500],
        'flat_price_area_mm2' => ['max' => 5_000_000],
    ],
    // The ceilings stop the settings screen from switching the protections off (ADR 0320): a one-time code lives at most ten
    // minutes (NIST SP 800-63B-4), a panel session idles at most eight hours (inside its 24 hour reauthentication ceiling), and
    // neither the number of codes nor the number of guesses per code can grow past ten. The rate limiters have their own table in
    // config/rate_limit_bounds.php.
    'security' => [
        'session_lifetime_minutes' => ['min' => 1, 'max' => 480],
        'otp_ttl_minutes' => ['min' => 1, 'max' => 10],
        'otp_max_attempts' => ['min' => 1, 'max' => 10],
        'otp_max_sends' => ['min' => 1, 'max' => 10],
        'otp_send_window_minutes' => ['min' => 5, 'max' => 1440],
        'upload_max_kilobytes' => ['min' => 1],
    ],
    'services' => [
        'travel_buffer_minutes' => ['max' => 480],
        'booking_horizon_days' => ['min' => 1, 'max' => 730],
    ],
    'inventory' => [
        'count_variance_threshold_basis_points' => ['min' => 1, 'max' => 10000],
    ],
    'cart' => [
        'guest_ttl_days' => ['min' => 1],
        'member_ttl_days' => ['min' => 1],
    ],
    'orders' => [
        'guest_link_ttl_days' => ['min' => 1],
    ],
    'shipping' => [
        // Carriers divide cm³ by 3000 at home and by 4000 to 6000 abroad; outside this range the figure is a typing slip.
        'desi_divisor' => ['min' => 1000, 'max' => 10000],
        'quote_ttl_minutes' => ['min' => 1],
        'tracking_poll_minutes' => ['min' => 1],
        'tracking_max_days' => ['min' => 1],
        'max_package_length_mm' => ['min' => 1],
    ],
    // The withdrawal period may be longer than the law requires, never shorter (config/legal.php `minimum_withdrawal_days`,
    // 2011/83/EU art. 9, Mesafeli Sözleşmeler Yönetmeliği m. 9).
    'returns' => [
        'withdrawal_days' => ['min' => 14],
    ],
    // The margin works both ways (ADR 0204); the ceilings stop a percent typed as basis points and a staleness window that
    // would switch the stale-rate protection off (ADR 0297).
    'regions' => [
        'fx_margin_basis_points' => ['min' => -1000, 'max' => 2000],
        'fx_stale_after_hours' => ['min' => 1, 'max' => 168],
    ],
    'appearance' => [
        // One listing page above this would load too many products and pictures at once (CJ-04).
        'products_per_page' => ['min' => 1, 'max' => 96],
        'listing_columns' => ['min' => 2, 'max' => 6],
        // The menu panel under a category lists a handful of products; more would push the panel off the screen (ADR-0769).
        'menu_products_limit' => ['min' => 1, 'max' => 12],
        'best_seller_period_days' => ['min' => 1, 'max' => 730],
    ],
    'reviews' => [
        'body_min_chars' => ['max' => 1000],
        'body_max_chars' => ['min' => 1, 'max' => 10000],
    ],
    'search' => [
        'suggest_min_chars' => ['min' => 1, 'max' => 10],
        'max_query_length' => ['min' => 1],
        'idle_product_count' => ['min' => 0, 'max' => 12],
        'idle_category_count' => ['min' => 0, 'max' => 20],
    ],
    'legal' => [
        'export_link_ttl_hours' => ['min' => 1],
        // Above this the page asks again before saving: the figure sets when a late delivery needs its own consent (CP-02, Q-84).
        'max_performance_days' => ['min' => 1, 'confirm_above' => 30],
        'cookie_consent_version' => ['min' => 1],
        'cookie_consent_ttl_days' => ['min' => 1],
    ],
    'integrations' => [
        'instagram_cache_minutes' => ['min' => 1],
    ],
    'backup' => [
        // The password that encrypts every archive; a short one can be tried out by a program (BCK-02).
        'archive_password' => ['min_length' => 12],
        'retention_count' => ['min' => 1],
        'drive_interval_days' => ['min' => 1],
        'drive_retention_count' => ['min' => 1],
        'health_max_age_hours' => ['min' => 1],
    ],
    'general' => [
        'admin_table_page_size' => ['min' => 5, 'max' => 100],
        'founding_year' => ['min' => 1900, 'max' => 2100],
        'dealer_code_min_digits' => ['min' => 1],
        'dealer_number_start' => ['min' => 1],
    ],
    'seo' => [
        'merchant_feed_interval_hours' => ['min' => 1],
        'price_valid_days' => ['min' => 1, 'max' => 365],
    ],
    'checkout' => [
        'order_note_max_length' => ['min' => 1],
    ],
    'retention' => [
        'privacy_request_response_days' => ['min' => 1],
        'consent_proof_retention_years' => ['min' => 1],
        'installation_photo_retention_months' => ['min' => 1],
        'dealer_application_retention_years' => ['min' => 1],
    ],
    'purchasing' => [
        'consumption_window_days' => ['min' => 1],
        'reorder_multiplier' => ['min' => 1],
        'margin_alert_window_days' => ['min' => 1],
        'labor_cost_per_line_minor' => ['min' => 0],
    ],
    'ai_bots' => [
        'llms_full_max_kilobytes' => ['min' => 1],
    ],
    'documents' => [
    ],
];
