<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Two switches of the installed app and the television screen (ADR-0768): the unread count on the app icon, and the large
 * focus, wide margins and remote control keys on a television browser. Both start on.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.app_badge_enabled', true);
        $this->migrator->add('appearance.tv_mode_enabled', true);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.app_badge_enabled');
        $this->migrator->delete('appearance.tv_mode_enabled');
    }
};
