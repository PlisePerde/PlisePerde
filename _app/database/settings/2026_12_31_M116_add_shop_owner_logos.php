<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The owner's two logos (14.12.2026): the white one stands in the dark footer, the black one names the owner in the structured data.
 * The files are the owner's; they are uploaded again in the general settings when they change.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.owner_logo', 'branding/fenetre-systems-logo-white.webp');
        $this->migrator->add('general.owner_logo_dark', 'branding/fenetre-systems-logo-black.webp');
    }

    public function down(): void
    {
        $this->migrator->delete('general.owner_logo');
        $this->migrator->delete('general.owner_logo_dark');
    }
};
