<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class MaintenanceSettings extends Settings
{
    public bool $enabled;

    /** @phpstan-var array<string, string> */
    public array $message;

    public ?string $expected_return_at = null;

    public static function group(): string
    {
        return 'maintenance';
    }
}
