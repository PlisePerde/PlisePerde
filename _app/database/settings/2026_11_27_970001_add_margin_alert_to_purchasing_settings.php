<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * ADR 0132: a supplier price increase warns the staff who may see costs when the gross margin of the recent sales falls below a
 * floor. The floor and the look-back window are settings, never code (no-hardcode).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('purchasing.margin_alert_basis_points', 3000);
        $this->migrator->add('purchasing.margin_alert_window_days', 30);
    }
};
