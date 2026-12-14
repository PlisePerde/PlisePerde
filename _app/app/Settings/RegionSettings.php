<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class RegionSettings extends Settings
{
    public string $base_currency;

    public string $default_country;

    public string $default_phone_country;

    /** @phpstan-var array<int|string, mixed> */
    public array $detection_order;

    public bool $region_estimation_enabled;

    /**
     * The country whose zone (and so currency) a language starts with before the visitor picks a region: the language of the page chooses the
     * first guess, the visitor's own choice and the delivery address still win (ADR-0806).
     *
     * @phpstan-var array<string, string>
     */
    public array $locale_countries;

    public string $fx_provider;

    public ?string $fx_rate_type = null;

    public int $fx_margin_basis_points;

    public string $fx_update_time;

    public int $fx_stale_after_hours;

    public static function group(): string
    {
        return 'regions';
    }
}
