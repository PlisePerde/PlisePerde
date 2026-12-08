<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class DocumentSettings extends Settings
{
    public string $internal_locale;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $qr_link_ttl_days = null;

    public static function group(): string
    {
        return 'documents';
    }
}
