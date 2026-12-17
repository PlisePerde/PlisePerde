<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class ShippingSettings extends Settings
{
    /** @phpstan-var array<int|string, mixed> */
    public array $enabled_carriers;

    /** @phpstan-var array<int|string, mixed> */
    public array $carrier_credentials;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $free_shipping_thresholds = null;

    public int $desi_divisor;

    public ?int $package_allowance_mm = null;

    public ?int $max_package_length_mm = null;

    public int $oversize_fee_minor;

    public int $quote_ttl_minutes;

    public ?string $sample_envelope_carrier = null;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $sample_envelope_fees = null;

    /** Samples ship free whatever the envelope fee is (ADR-0832); off, a cart of samples only pays the envelope fee once. */
    public bool $sample_shipping_free = false;

    public ?int $tracking_poll_minutes = null;

    public int $tracking_max_days;

    public bool $rates_include_tax;

    public static function group(): string
    {
        return 'shipping';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'carrier_credentials',
        ];
    }
}
