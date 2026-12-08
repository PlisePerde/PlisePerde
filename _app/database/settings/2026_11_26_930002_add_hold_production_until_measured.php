<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * Q-48 recommendation (HZM-13): an order that bought an on-site measurement does not start production before the visit is over.
 * The shop can switch the hold off in the panel.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('services.hold_production_until_measured', true);
    }
};
