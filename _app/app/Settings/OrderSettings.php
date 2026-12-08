<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class OrderSettings extends Settings
{
    public int $complete_after_days;

    public int $guest_link_ttl_days;

    public string $number_prefix;

    public static function group(): string
    {
        return 'orders';
    }
}
