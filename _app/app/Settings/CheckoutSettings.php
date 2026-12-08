<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class CheckoutSettings extends Settings
{
    public bool $guest_checkout_enabled;

    public int $order_note_max_length;

    public static function group(): string
    {
        return 'checkout';
    }
}
