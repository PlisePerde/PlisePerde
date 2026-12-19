<?php

declare(strict_types=1);

use Illuminate\Support\Str;

/*
| Cookie and tag register (KVG-06): the cookie policy table is generated from this list, and the consent code reads the
| same categories. A first-party lifetime points at the setting that really sets the cookie (`minutes_from`), so the table never
| types a number of its own; third-party lifetimes carry the provider's documented value (`count`). No lifetime is in the
| language files (CookieDurationLabel). `necessary` is always on; `analytics` and `marketing` load only after consent (KVG-08).
*/
return [
    'categories' => ['necessary', 'analytics', 'marketing'],

    // Days a cookie choice is kept while the legal.cookie_consent_ttl_days setting is empty (about six months, Q-85).
    'consent_default_ttl_days' => 182,

    'cookies' => [
        // `consent_choice` is not a fixed label: the policy table prints the real lifetime (ConsentLifetime).
        ['name' => 'cookie_consent', 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'consent', 'duration' => 'consent_choice', 'party' => 'first'],
        ['name' => env('SESSION_COOKIE', Str::slug((string) env('APP_NAME', 'laravel')).'-session'), 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'session', 'duration' => 'session', 'party' => 'first'],
        ['name' => 'cart_token', 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'cart', 'duration' => ['unit' => 'days', 'minutes_from' => 'cart.cookie_minutes'], 'party' => 'first'],
        ['name' => 'region', 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'region', 'duration' => ['unit' => 'days', 'minutes_from' => 'regions.cookie_minutes'], 'party' => 'first'],
        ['name' => 'maintenance_login', 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'maintenance_sign_in', 'duration' => ['unit' => 'minutes', 'minutes_from' => 'maintenance.login_pass_minutes'], 'party' => 'first'],
        ['name' => 'XSRF-TOKEN', 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'security', 'duration' => 'session', 'party' => 'first'],
        // Written only when the visitor ticks "remember me" at sign-in; strictly necessary for what they asked for.
        ['name' => 'remember_customer_*', 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'remember_login', 'duration' => ['unit' => 'days', 'minutes_from' => 'auth.guards.customer.remember'], 'party' => 'first'],
        ['name' => 'remember_web_*', 'provider' => 'site', 'category' => 'necessary', 'purpose' => 'remember_login', 'duration' => ['unit' => 'days', 'minutes_from' => 'auth.guards.web.remember'], 'party' => 'first'],
        ['name' => '_ga', 'provider' => 'Google', 'category' => 'analytics', 'purpose' => 'statistics', 'duration' => ['unit' => 'years', 'count' => 2], 'party' => 'first'],
        ['name' => '_ga_*', 'provider' => 'Google', 'category' => 'analytics', 'purpose' => 'statistics', 'duration' => ['unit' => 'years', 'count' => 2], 'party' => 'first'],
        ['name' => '_gid', 'provider' => 'Google', 'category' => 'analytics', 'purpose' => 'statistics', 'duration' => ['unit' => 'days', 'count' => 1], 'party' => 'first'],
        ['name' => '_fbp', 'provider' => 'Meta', 'category' => 'marketing', 'purpose' => 'advertising', 'duration' => ['unit' => 'months', 'count' => 3], 'party' => 'first'],
        ['name' => '__gads', 'provider' => 'Google', 'category' => 'marketing', 'purpose' => 'advertising', 'duration' => ['unit' => 'months', 'count' => 13], 'party' => 'first'],
        ['name' => '__gpi', 'provider' => 'Google', 'category' => 'marketing', 'purpose' => 'advertising', 'duration' => ['unit' => 'months', 'count' => 13], 'party' => 'first'],
        ['name' => '_fbc', 'provider' => 'Meta', 'category' => 'marketing', 'purpose' => 'advertising', 'duration' => ['unit' => 'months', 'count' => 3], 'party' => 'first'],
    ],

    // KVG-06a: browser storage that is not a cookie. Never sent to the server and never identifies a person; every key the
    // front-end code writes must be listed here (tests/Feature/Consent/BrowserStorageRegisterTest).
    'storage' => [
        ['key' => 'pwa.install', 'type' => 'local_storage', 'purpose' => 'install_prompt', 'duration' => 'unlimited'],
        ['key' => 'pwa.visit-counted', 'type' => 'session_storage', 'purpose' => 'install_prompt', 'duration' => 'session'],
        ['key' => 'locale.suggestion', 'type' => 'local_storage', 'purpose' => 'locale_suggestion_dismissed', 'duration' => 'unlimited'],
        ['key' => 'favorites', 'type' => 'local_storage', 'purpose' => 'favorites', 'duration' => 'unlimited'],
        ['key' => 'saved_configurations', 'type' => 'local_storage', 'purpose' => 'saved_configurations', 'duration' => 'unlimited'],
        ['key' => 'recently_viewed', 'type' => 'local_storage', 'purpose' => 'recently_viewed', 'duration' => 'unlimited'],
        ['key' => 'compare_products', 'type' => 'local_storage', 'purpose' => 'compare_products', 'duration' => 'unlimited'],
        ['key' => 'listing.view', 'type' => 'local_storage', 'purpose' => 'listing_view', 'duration' => 'unlimited'],
        ['key' => 'listing.columns', 'type' => 'local_storage', 'purpose' => 'listing_view', 'duration' => 'unlimited'],
        ['key' => 'listing.place', 'type' => 'session_storage', 'purpose' => 'listing_place', 'duration' => 'session'],
        ['key' => 'search.recent.*', 'type' => 'local_storage', 'purpose' => 'recent_searches', 'duration' => 'unlimited'],
        ['key' => 'announcement.dismissed', 'type' => 'session_storage', 'purpose' => 'announcement_dismissed', 'duration' => 'session'],
        ['key' => 'analytics-purchase-*', 'type' => 'session_storage', 'purpose' => 'purchase_event_once', 'duration' => 'session'],
    ],
];
