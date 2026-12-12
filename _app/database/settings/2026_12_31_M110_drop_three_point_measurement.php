<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The visitor's "measured at three points" helper left the product page (11.12.2026), so its switch goes with it. The staff measurement
 * record keeps its own three point fields; this removes only the storefront setting.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('catalog.three_point_measurement_enabled');
    }

    public function down(): void
    {
        $this->migrator->add('catalog.three_point_measurement_enabled', true);
    }
};
