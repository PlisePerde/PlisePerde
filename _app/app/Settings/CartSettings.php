<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class CartSettings extends Settings
{
    public int $guest_ttl_days;

    public int $member_ttl_days;

    public bool $line_copy_enabled;

    public bool $room_names_enabled;

    /** @var array<string, string> language => window or room names offered while typing, separated by commas */
    public array $room_suggestions;

    public bool $coupon_in_cart_enabled;

    /** Sizes and choices kept in the visitor's browser: from the configurator and as "save for later" in the cart. */
    public bool $saved_list_enabled;

    public bool $share_enabled;

    public bool $measure_confirmation_enabled;

    /** @var array<string, string> language => wording of the confirmation; empty uses the built-in sentence */
    public array $measure_confirmation_text;

    public static function group(): string
    {
        return 'cart';
    }
}
