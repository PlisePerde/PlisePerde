<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The Instagram feed is on when the account id and token are filled (ICR-67); the unused on/off switch is removed.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('integrations.instagram_enabled');
    }

    public function down(): void
    {
        $this->migrator->add('integrations.instagram_enabled', false);
    }
};
