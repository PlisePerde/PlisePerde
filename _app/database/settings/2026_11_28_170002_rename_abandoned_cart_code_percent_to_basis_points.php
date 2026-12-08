<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * SET-16: a rate key ends in the full unit `_basis_points`, not in an abbreviation. The stored value is kept.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->rename('automations.abandoned_cart_code_percent_bp', 'automations.abandoned_cart_code_percent_basis_points');
    }

    public function down(): void
    {
        $this->migrator->rename('automations.abandoned_cart_code_percent_basis_points', 'automations.abandoned_cart_code_percent_bp');
    }
};
