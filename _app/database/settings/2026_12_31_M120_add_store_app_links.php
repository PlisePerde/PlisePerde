<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The store pages of the mobile apps (14.12.2026): the footer shows the App Store and Google Play badges only while the matching address
 * is typed in the panel (General > Mobile App), so a badge never leads to a page that does not exist yet.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.app_store_link', null);
        $this->migrator->add('general.google_play_link', null);
    }

    public function down(): void
    {
        $this->migrator->delete('general.app_store_link');
        $this->migrator->delete('general.google_play_link');
    }
};
