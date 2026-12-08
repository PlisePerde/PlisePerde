<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The product card no longer shows the production time, so its switch goes (it was added in K-04).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('appearance.card_lead_time_enabled');
    }

    public function down(): void
    {
        $this->migrator->add('appearance.card_lead_time_enabled', true);
    }
};
