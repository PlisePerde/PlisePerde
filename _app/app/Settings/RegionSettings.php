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
