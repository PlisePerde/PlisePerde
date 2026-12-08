<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * A counted difference above this share of the booked stock needs a second person's approval (AX-03, ADR 0321). Ten percent;
 * empty switches the rule off.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('inventory.count_variance_threshold_basis_points', 1000);
    }

    public function down(): void
    {
        $this->migrator->delete('inventory.count_variance_threshold_basis_points');
    }
};
