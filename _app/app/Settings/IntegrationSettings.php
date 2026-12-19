<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class IntegrationSettings extends Settings
{
    public ?string $ga4_measurement_id = null;

    public ?string $gtm_container_id = null;

    public ?string $meta_pixel_id = null;

    /** Ahrefs Web Analytics site key: a cookieless count of visits, loaded without a consent choice. */
    public ?string $ahrefs_analytics_key = null;

    /** Google AdSense publisher id (`ca-pub-…`): the account tag is in every head, the ad script loads after a marketing choice. Empty keeps AdSense off. */
    public ?string $adsense_publisher_id = null;

    /** While Google reviews the site, the AdSense script loads without a marketing choice; switched off, it waits for the choice. */
    public bool $adsense_without_consent = false;

    public ?string $meta_capi_access_token = null;

    public ?string $instagram_user_id = null;

    public ?string $instagram_access_token = null;

    public int $instagram_cache_minutes;

    public ?string $instagram_profile_url = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $social_profiles;

    /** @phpstan-var array<int|string, mixed> network keys in the order the icons are shown */
    public array $social_order;

    public ?string $merchant_center_id = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $merchant_api_credentials;

    /** @phpstan-var array<int|string, mixed> */
    public array $merchant_feed_basic_auth;

    public ?string $ads_txt_lines = null;

    public ?string $e_invoice_driver = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $e_invoice_credentials;

    public ?string $tcmb_evds_api_key = null;

    public ?string $ai_provider = null;

    public ?string $ai_model = null;

    public ?string $ai_api_key = null;

    /** The read-only catalogue API (spec 060); off until its release is decided (ADR-0063). */
    public bool $public_api_enabled;

    public static function group(): string
    {
        return 'integrations';
    }

    /**
     * The measurement ids (GA4, GTM, Meta pixel) are printed in the page markup and are not secrets, so they are not listed (ADR 0079).
     *
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'meta_capi_access_token',
            'instagram_access_token',
            'merchant_api_credentials',
            'merchant_feed_basic_auth',
            'e_invoice_credentials',
            'tcmb_evds_api_key',
            'ai_api_key',
        ];
    }
}
