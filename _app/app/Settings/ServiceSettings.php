<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class ServiceSettings extends Settings
{
    /** @phpstan-var array<int|string, mixed> */
    public array $service_provinces;

    /** @phpstan-var array<int|string, mixed> */
    public array $excluded_districts;

    public bool $installation_enabled;

    public bool $measurement_enabled;

    public ?int $installation_product_id = null;

    public ?int $measurement_product_id = null;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $appointment_slot_minutes = null;

    public ?int $appointment_lead_days = null;

    public ?int $customer_cancel_cutoff_hours = null;

    /** How many days past the first bookable day a customer may ask for; empty keeps config/appointments.php. */
    public ?int $booking_horizon_days = null;

    /** The free time a team keeps between two visits, for the way there (ADR 0321). */
    public int $travel_buffer_minutes;

    public int $installation_min_photos;

    public ?bool $sample_enabled = null;

    public ?int $sample_fee_minor = null;

    public ?int $sample_max_per_order = null;

    /** @phpstan-var array<string, string> when samples are sent, one sentence per language (G-03) */
    public array $sample_dispatch_text;

    public bool $hold_production_until_measured;

    public static function group(): string
    {
        return 'services';
    }
}
