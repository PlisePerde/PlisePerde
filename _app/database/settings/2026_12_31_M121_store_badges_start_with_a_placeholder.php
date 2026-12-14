<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Until the apps are in the stores (14.12.2026, owner's decision) the footer badges lead to `#`; the real addresses are typed in the panel
 * (General > Mobile App). An address the owner has already typed is kept.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('general.app_store_link', static fn (mixed $url): string => blank($url) ? '#' : (string) $url);
        $this->migrator->update('general.google_play_link', static fn (mixed $url): string => blank($url) ? '#' : (string) $url);
    }

    public function down(): void {}
};
