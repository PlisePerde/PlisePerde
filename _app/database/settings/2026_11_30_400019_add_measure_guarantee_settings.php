<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The measure guarantee: one free remake when the buyer measured wrong (G-01). A business promise, so it ships off.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('returns.measure_guarantee_enabled', false);
        $this->migrator->add('returns.measure_guarantee_days');
        $this->migrator->add('returns.measure_guarantee_max_units');
        $this->migrator->add('returns.measure_guarantee_terms', []);
    }

    public function down(): void
    {
        foreach (['measure_guarantee_enabled', 'measure_guarantee_days', 'measure_guarantee_max_units', 'measure_guarantee_terms'] as $name) {
            $this->migrator->delete('returns.'.$name);
        }
    }
};
