<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Lets the visitor type three measurements and take the smallest one (W-05).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('catalog.three_point_measurement_enabled', true);
    }

    public function down(): void
    {
        $this->migrator->delete('catalog.three_point_measurement_enabled');
    }
};
