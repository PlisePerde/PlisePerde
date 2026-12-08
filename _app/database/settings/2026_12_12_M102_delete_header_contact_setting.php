<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The strip above the header shows a menu instead of the contact links (spec 066, ADR-0745), so their switch has no reader left.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('appearance.header_contact_enabled');
    }

    public function down(): void
    {
        $this->migrator->add('appearance.header_contact_enabled', true);
    }
};
