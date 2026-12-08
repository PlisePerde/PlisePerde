<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Q-60 (accepted): an order is taken while material is short and the supplier lead time is added to the delivery date.
 * Q-50 (recommended defaults from the docs/03-domain/production.md examples): cut-off 14:00 Istanbul time, no packing days.
 * Values the administrator already set stay untouched.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('inventory.allow_backorder', true);
        $this->migrator->add('inventory.backorder_fallback_lead_days', 14);
        $this->migrator->add('production.cut_tolerance_mm', 1);
        $this->migrator->update('production.daily_cutoff_time', static fn (?string $value): string => $value ?? '14:00');
        $this->migrator->update('production.packing_days', static fn (?int $value): int => $value ?? 0);
    }
};
