<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class ContactSettings extends Settings
{
    public string $phone_display;

    public string $phone_e164;

    public string $whatsapp_e164;

    public string $email;

    public string $address_neighbourhood;

    public string $address_street;

    public string $address_postal_code;

    public string $address_district;

    public string $address_city;

    public string $address_country;

    public string $latitude;

    public string $longitude;

    public string $maps_share_url;

    public string $maps_url;

    public ?string $google_place_id = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $opening_hours;

    /** @phpstan-var array<int|string, mixed> */
    public array $special_hours;

    /** @phpstan-var array<string, string> */
    public array $holiday_notice;

    /** @phpstan-var array<string, string> */
    public array $showroom_info;

    /** The written message part of the contact page form (K-12). */
    public bool $form_enabled;

    /** The call-back request part of the same form. */
    public bool $callback_enabled;

    /** @phpstan-var array<string, string> topics a visitor chooses from, one per line, per language */
    public array $form_topics;

    public static function group(): string
    {
        return 'contact';
    }
}
