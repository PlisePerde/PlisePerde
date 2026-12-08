<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * Staff reach the site in maintenance mode through their own signed-in session (Q-115, ADR-0029), so the IP list and the secret
 * key were never read by any code. Both settings go, so the panel and the settings export do not offer a control that does nothing.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('maintenance.allowed_ips');
        $this->migrator->delete('maintenance.bypass_secret');
    }
};
