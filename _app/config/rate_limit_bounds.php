<?php

declare(strict_types=1);

/*
 * How far the settings screen may loosen a named limiter of `security.rate_limits` (ADR 0320): `max` is the largest number of
 * attempts, `min_decay_seconds` the shortest window they may be counted in. No limiter may count more than 100 attempts against
 * one sign-in identifier (NIST SP 800-63B-4), and no window may be longer than `max_decay_seconds`, which would lock real
 * visitors out for more than a day. A limiter without a row takes `default`.
 */
return [
    'max_decay_seconds' => 86400,

    'default' => ['max' => 600, 'min_decay_seconds' => 60],

    'limiters' => [
        // Credentials, codes and guessable references.
        'login' => ['max' => 10, 'min_decay_seconds' => 60],
        'login_ip' => ['max' => 100, 'min_decay_seconds' => 60],
        'login_identifier' => ['max' => 100, 'min_decay_seconds' => 900],
        'password_reset' => ['max' => 10, 'min_decay_seconds' => 600],
        'password_reset_ip' => ['max' => 50, 'min_decay_seconds' => 600],
        'otp_send_ip' => ['max' => 50, 'min_decay_seconds' => 600],
        'register' => ['max' => 20, 'min_decay_seconds' => 600],
        'email_verification' => ['max' => 20, 'min_decay_seconds' => 60],
        'coupon' => ['max' => 30, 'min_decay_seconds' => 600],
        'order_lookup' => ['max' => 20, 'min_decay_seconds' => 600],
        'forms' => ['max' => 30, 'min_decay_seconds' => 60],
        'stock_alert' => ['max' => 20, 'min_decay_seconds' => 600],
        'token_submit' => ['max' => 100, 'min_decay_seconds' => 60],
        // Ordinary traffic: the ceilings are ten times the shipped values.
        'webhooks' => ['max' => 3000, 'min_decay_seconds' => 60],
        'csp_report' => ['max' => 300, 'min_decay_seconds' => 60],
        'livewire_update' => ['max' => 6000, 'min_decay_seconds' => 60],
        'review_photo' => ['max' => 1200, 'min_decay_seconds' => 60],
        'moved_media' => ['max' => 1200, 'min_decay_seconds' => 60],
    ],
];
