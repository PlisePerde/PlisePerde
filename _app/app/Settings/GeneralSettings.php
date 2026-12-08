<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class GeneralSettings extends Settings
{
    public string $brand_name;

    /** @phpstan-var array<string, string> */
    public array $brand_slogan;

    public string $site_url;

    public ?string $logo = null;

    public ?string $logo_mail = null;

    public ?string $favicon = null;

    public ?string $pwa_icon = null;

    /** @phpstan-var array<int|string, string> uploaded install-sheet screenshots, paths on the PWA disk (PWA-31) */
    public array $pwa_screenshots;

    public string $app_short_name;

    public string $timezone;

    public string $developer_name;

    public string $developer_url;

    public string $dealer_code_prefix;

    /** @phpstan-var array<int|string, mixed> */
    public array $dealer_code_previous_prefixes;

    public int $dealer_code_min_digits;

    /** Rows an admin table lists per page; the "per page" menu offers the common sizes beside it (spec 077). */
    public int $admin_table_page_size;

    public ?int $dealer_number_start = null;

    public static function group(): string
    {
        return 'general';
    }
}
