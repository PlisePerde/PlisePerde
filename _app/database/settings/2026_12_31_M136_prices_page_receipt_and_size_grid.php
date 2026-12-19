<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The prices page's own figures (spec 103, ADR-0840): the window its price receipt prices line by line ("width x height" in
 * centimetres, not a round size so the rounding shows), the mounting that receipt carries (a mounting option's value key), and the
 * widths and heights of its width × height price grid in centimetres.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pricing.receipt_size', '87x143');
        $this->migrator->add('pricing.receipt_mounting', 'adhesive');
        $this->migrator->add('pricing.grid_widths_cm', [40, 60, 80, 100, 120, 140]);
        $this->migrator->add('pricing.grid_heights_cm', [100, 150, 200, 250, 300]);
    }

    public function down(): void
    {
        $this->migrator->delete('pricing.receipt_size');
        $this->migrator->delete('pricing.receipt_mounting');
        $this->migrator->delete('pricing.grid_widths_cm');
        $this->migrator->delete('pricing.grid_heights_cm');
    }
};
