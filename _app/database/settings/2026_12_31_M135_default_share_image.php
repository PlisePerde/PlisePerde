<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The shop-wide share picture is the brand card the owner supplied (user decision 18.12.2026): `branding/plise-perde-og-image.webp`,
 * 1920x1008, served as it is. It replaces the picture drawn from the brand data; a picture already chosen in the settings stays.
 */
return new class extends SettingsMigration
{
    private const string PICTURE = 'branding/plise-perde-og-image.webp';

    public function up(): void
    {
        $this->migrator->update('seo.default_og_image', static fn (mixed $current): mixed => is_string($current) && trim($current) !== '' ? $current : self::PICTURE);
    }

    public function down(): void {}
};
