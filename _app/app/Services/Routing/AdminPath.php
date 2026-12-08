<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Settings\SecuritySettings;

/**
 * Single source of the admin panel path (YON-18, ADM-05). The setting is the truth; when it cannot be read
 * (empty database during migrate, undecryptable settings, error pages) the technical default keeps the app booting.
 */
final readonly class AdminPath
{
    public function current(): string
    {
        return $this->configured() ?? $this->default();
    }

    public function isReadable(): bool
    {
        return $this->configured() !== null;
    }

    public function default(): string
    {
        return config()->string('urls.default_admin_path');
    }

    /**
     * The raw setting value; null when it cannot be read.
     */
    private function configured(): ?string
    {
        // Never silent on a live shop (YON-21): the fallback is logged there, and caching routes with it is refused
        // (RefuseRouteCacheWithoutAdminPath).
        $path = rescue(static fn (): string => app(SecuritySettings::class)->admin_path, null, static fn (): bool => app()->isProduction());

        return is_string($path) && $path !== '' ? $path : null;
    }
}
