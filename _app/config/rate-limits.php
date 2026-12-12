<?php

declare(strict_types=1);

/*
 * Fallback values for named rate limiters when the security.rate_limits setting cannot be read (security.md §4).
 * Keys are the snake_case names used in the setting; the limiter name replaces underscores with hyphens.
 */
return [
    'login' => ['max' => 5, 'decay_seconds' => 60],
    // Sign-in submissions from one address, whoever is typed: higher than the per-identifier limit so people behind one NAT are not stopped.
    'login_ip' => ['max' => 20, 'decay_seconds' => 60],
    'login_identifier' => ['max' => 30, 'decay_seconds' => 900],
    'password_reset' => ['max' => 3, 'decay_seconds' => 900],
    'password_reset_ip' => ['max' => 10, 'decay_seconds' => 900],
    'otp_send_ip' => ['max' => 10, 'decay_seconds' => 600],
    'register' => ['max' => 5, 'decay_seconds' => 3600],
    'email_verification' => ['max' => 10, 'decay_seconds' => 60],
    'coupon' => ['max' => 10, 'decay_seconds' => 600],
    'search' => ['max' => 60, 'decay_seconds' => 60],
    'forms' => ['max' => 5, 'decay_seconds' => 600],
    'order_lookup' => ['max' => 5, 'decay_seconds' => 900],
    'wizard_price' => ['max' => 60, 'decay_seconds' => 60],
    'stock_alert' => ['max' => 5, 'decay_seconds' => 3600],
    'api' => ['max' => 60, 'decay_seconds' => 60],
    // The anonymous read-only catalogue API (spec 060, API-04).
    'public_api' => ['max' => 60, 'decay_seconds' => 60],
    'webhooks' => ['max' => 300, 'decay_seconds' => 60],
    'csp_report' => ['max' => 30, 'decay_seconds' => 60],
    // The ceiling of the shared Livewire update endpoint (P7-011), per signed-in user or address; the forms keep their own tighter limits.
    'livewire_update' => ['max' => 600, 'decay_seconds' => 60],
    // SEC-17: the remaining public endpoints, so no limit is written into a route or a component.
    'storefront_actions' => ['max' => 60, 'decay_seconds' => 60],
    'merchant_feed' => ['max' => 60, 'decay_seconds' => 60],
    'token_page_view' => ['max' => 60, 'decay_seconds' => 60],
    'token_submit' => ['max' => 30, 'decay_seconds' => 60],
    'download' => ['max' => 30, 'decay_seconds' => 60],
    'review_photo' => ['max' => 120, 'decay_seconds' => 60],
    'livewire_upload' => ['max' => 20, 'decay_seconds' => 60],
    // Redirects from the former address of a renamed picture; one page may ask for many.
    'moved_media' => ['max' => 120, 'decay_seconds' => 60],
];
