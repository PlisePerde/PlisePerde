<?php

declare(strict_types=1);

return [

    /*
     * The one password rule (MUS-64, security.md §5): `Password::defaults()` reads it; letters and digits are required as well.
     */
    'password' => [
        'min_length' => 10,
        // A new password is looked up in known breaches (Password::uncompromised, k-anonymity: only the first five characters of
        // its SHA-1 leave the server). When the service does not answer in time the password is accepted and the failure is
        // reported (ADR 0320).
        'breach_check' => true,
        'breach_check_timeout_seconds' => 3,
    ],

    // What the "recommended values" button of the security settings fills in; the limiters take the values of config/rate-limits.php.
    'recommended' => [
        'session_lifetime_minutes' => null,
        'otp_ttl_minutes' => 10,
        'otp_max_attempts' => 5,
        'otp_max_sends' => 3,
        'otp_send_window_minutes' => 10,
    ],

    /*
     * Content-Security-Policy is enforced in production by default and reports only elsewhere (GVN-04, Q-21, ADR 0090).
     * CSP_ENFORCE overrides either way; a production incident may switch it to false for a short time, never as a default.
     */
    'csp_enforce' => (bool) env('CSP_ENFORCE', env('APP_ENV') === 'production'),

    /** Alpine's standard build evaluates expressions; kept on by ADR-0081 and ADR-0095 (Q-21), switched off only after the csp_safe migration. */
    'csp_unsafe_eval' => (bool) env('CSP_UNSAFE_EVAL', true),

    /*
     * Proxies whose X-Forwarded-* headers and CDN headers are believed (ADR 0076). TRUSTED_PROXIES is a comma-separated list of
     * IP addresses or CIDR ranges, `*` to trust the directly connected hop (only when the origin accepts traffic from the proxy
     * alone, e.g. a firewall that admits Cloudflare ranges), empty for none. With none, client IPs are the socket address.
     */
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    /*
     * Extra host names the application answers to besides the hosts of APP_URL and `general.site_url` (comma separated, each with
     * its www form added). Any other Host header is refused with 400 outside local and test runs, so a forged header can neither
     * poison the page cache nor steer a link (TD-055).
     */
    'trusted_hosts' => env('TRUSTED_HOSTS', ''),

    /*
     * Set to true only when the origin's firewall admits the proxy or CDN alone; ops:launch-check refuses TRUSTED_PROXIES=* without it,
     * because a reachable origin would let anyone forge X-Forwarded-For and walk around every IP rate limit.
     */
    'trusted_proxies_origin_locked' => (bool) env('TRUSTED_PROXIES_ORIGIN_LOCKED', false),

    'csp_report_uri' => '/csp-report',

    'csp_report_max_bytes' => 8192,

    'csp_report_log_channel' => env('CSP_REPORT_LOG_CHANNEL', 'single'),

    /*
     * Hosts each measurement provider needs, added to the storefront policy only while its tag is configured in the
     * integration settings (App\Services\Security\AnalyticsCspSources).
     */
    'csp_analytics' => [
        // Google's published policy for GA4 and Tag Manager: GA4 also reports to analytics.google.com, www.google.com and
        // stats.g.doubleclick.net (and the visitor's country Google host for audiences); without them no hit is ever received.
        // With Google signals or a linked Ads account the tag also sends its conversion hits to pagead2.googlesyndication.com.
        'google' => [
            'script-src' => ['https://*.googletagmanager.com'],
            'connect-src' => ['https://*.googletagmanager.com', 'https://*.google-analytics.com', 'https://analytics.google.com', 'https://*.analytics.google.com', 'https://*.g.doubleclick.net', 'https://*.google.com', 'https://*.google.com.tr', 'https://pagead2.googlesyndication.com'],
            'img-src' => ['https://*.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.g.doubleclick.net', 'https://*.google.com', 'https://*.google.com.tr', 'https://pagead2.googlesyndication.com'],
        ],
        'ahrefs' => [
            'script-src' => ['https://analytics.ahrefs.com'],
            'connect-src' => ['https://analytics.ahrefs.com'],
        ],
        // Google AdSense (auto ads): the library, the ad frames and the beacons of the ad network; added only while a publisher id is set.
        // The library sizes its frames with a style attribute, so attributes alone are let in; a <style> block still needs the nonce.
        'adsense' => [
            'style-src-attr' => ["'unsafe-inline'"],
            'script-src' => ['https://pagead2.googlesyndication.com', 'https://partner.googleadservices.com', 'https://tpc.googlesyndication.com', 'https://www.googletagservices.com'],
            'connect-src' => ['https://pagead2.googlesyndication.com', 'https://*.g.doubleclick.net', 'https://*.google.com', 'https://*.google.com.tr', 'https://*.adtrafficquality.google'],
            'img-src' => ['https://pagead2.googlesyndication.com', 'https://*.g.doubleclick.net', 'https://*.google.com', 'https://*.google.com.tr', 'https://*.adtrafficquality.google'],
            'frame-src' => ['https://googleads.g.doubleclick.net', 'https://tpc.googlesyndication.com', 'https://www.google.com', 'https://*.adtrafficquality.google'],
        ],
        'meta' => [
            'script-src' => ['https://connect.facebook.net'],
            'connect-src' => ['https://connect.facebook.net', 'https://www.facebook.com'],
            'img-src' => ['https://www.facebook.com'],
        ],
    ],

    /*
     * Cloudflare Turnstile (SEC-14): the keys come from the security settings; only while the check is switched on the
     * storefront policy lets these hosts in (App\Services\Security\TurnstileVerifier).
     */
    'turnstile' => [
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        'script_url' => 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
        'host' => 'https://challenges.cloudflare.com',
        'timeout_seconds' => 5,
    ],

    /** How long the signed link in the e-mail verification message stays valid (MUS-13). */
    'email_verification_link_minutes' => 60,

    'hsts_max_age_seconds' => 31536000,

    // Least max-age (one year, hstspreload.org) at which the `preload` token may be sent.
    'hsts_preload_min_seconds' => 31536000,

    /*
    | Both widen HSTS to every sub-domain and, with preload, to browser lists that are hard to leave (ADR 0028). They stay off until every
    | sub-domain of the brand's domain is served over HTTPS; switch them on with the environment, never in code.
    */
    'hsts_include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', false),

    'hsts_preload' => (bool) env('HSTS_PRELOAD', false),

    'permissions_policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',

    'referrer_policy' => 'strict-origin-when-cross-origin',

    /** Most accounts that may hold the super admin role, which bypasses every permission check (PKG-06). */
    'max_super_admins' => (int) env('MAX_SUPER_ADMINS', 2),

    /*
     * A lockout is written to the audit log once per identifier and address within this many seconds (the event fires on every refused try).
     */
    'lockout_audit_seconds' => 300,

    /*
     * Two-factor authentication is mandatory for staff (ADM-07, ROL-04). Only a local environment may switch it off
     * through ADMIN_MFA_REQUIRED=false; production keeps it on.
     */
    'mfa_required' => (bool) env('ADMIN_MFA_REQUIRED', true),

    /*
     * The e-mailed code is a second factor next to the authenticator app. A hijacked mailbox then opens the panel, so it can be switched
     * off once every staff member has an authenticator (ADR 0028); the default keeps it, so nobody is locked out on upgrade.
     */
    'mfa_email_factor' => (bool) env('ADMIN_MFA_EMAIL_FACTOR', true),
];
