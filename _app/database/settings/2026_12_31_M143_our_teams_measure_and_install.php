<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Our teams measure and install in the service provinces (owner's decision, 19.12.2026). With both switches off the region pages said
 * the customer installs, and the appointment form refused every visit. No service product is set, so nothing is added to the basket.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('services.measurement_enabled', static fn (): bool => true);
        $this->migrator->update('services.installation_enabled', static fn (): bool => true);
    }

    /** Forward only: the switches are changed in the service settings. */
    public function down(): void {}
};
