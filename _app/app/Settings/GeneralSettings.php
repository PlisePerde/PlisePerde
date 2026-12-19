<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class GeneralSettings extends Settings
{
    public string $brand_name;

    /** @phpstan-var array<string, string> */
    public array $brand_slogan;

    /**
     * The short description under the logo in the footer, per language (not the slogan above: this is a sentence or two about the shop).
     *
     * @phpstan-var array<string, string>
     */
    public array $footer_description;

    public string $site_url;

    public ?string $logo = null;

    public ?string $logo_mail = null;

    /** The brand's own footer lockup (wordmark, slogan and maker line) for the dark footer, a path on the public disk; empty falls back to `logo` in white. */
    public ?string $footer_logo = null;

    public ?string $favicon = null;

    public ?string $pwa_icon = null;

    /** @phpstan-var array<int|string, string> uploaded install-sheet screenshots, paths on the PWA disk (PWA-31) */
    public array $pwa_screenshots;

    public string $app_short_name;

    public string $timezone;

    public string $developer_name;

    public string $developer_url;

    /** The company that owns the shop and makes its products (footer line, `parentOrganization` of the structured data); empty hides both. */
    /** The page of the iPhone app in the App Store (https); the footer badge shows only while it is set. */
    public ?string $app_store_link = null;

    /** The page of the Android app in Google Play (https); the footer badge shows only while it is set. */
    public ?string $google_play_link = null;

    public ?string $owner_name = null;

    public ?string $owner_url = null;

    /** The year the shop was founded: the structured data's `foundingDate` and the home page's about section. */
    public ?int $founding_year = null;

    /** The owner's registered trade name, exactly as on its tax certificate (`parentOrganization.legalName`). */
    public ?string $owner_legal_name = null;

    /** The owner's logo for a dark background (the footer), a path on the public disk. */
    public ?string $owner_logo = null;

    /** The owner's logo for a light background (structured data, printed matter), a path on the public disk. */
    public ?string $owner_logo_dark = null;

    public string $dealer_code_prefix;

    /** @phpstan-var array<int|string, mixed> */
    public array $dealer_code_previous_prefixes;

    public int $dealer_code_min_digits;

    /** Rows an admin table lists per page; the "per page" menu offers the common sizes beside it (spec 077). */
    public int $admin_table_page_size;

    public ?int $dealer_number_start = null;

    /**
     * Countries outside the sales zones a dealer may still apply from (ISO codes, ADR-0846): shown on the dealership page beside the zone
     * countries, with terms settled on application since the shop does not sell there itself.
     *
     * @var list<string>
     */
    public array $dealer_extra_countries = [];

    /**
     * The countries the dealership page shows first and large, in this order (ISO codes); one that is not in the network is skipped.
     *
     * @var list<string>
     */
    public array $dealer_featured_countries = [];

    public static function group(): string
    {
        return 'general';
    }
}
