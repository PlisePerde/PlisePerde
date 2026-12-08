<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Extra size units of the configurator (W-09) and its window drawing (W-12).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('catalog.size_units', []);
        $this->migrator->add('catalog.wizard_preview_enabled', true);
    }

    public function down(): void
    {
        $this->migrator->delete('catalog.size_units');
        $this->migrator->delete('catalog.wizard_preview_enabled');
    }
};
