<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * IAD-64: the shortest warranty a policy may give, set once the lawyer confirms the statutory minimum (Q-14); empty until then.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('returns.min_warranty_months');
    }

    public function down(): void
    {
        $this->migrator->delete('returns.min_warranty_months');
    }
};
