<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The time a team keeps free between two visits (60 minutes, owner's decision 30.11.2026) and how far ahead a customer may ask for
 * a visit (empty keeps today's 90 days of config/appointments.php).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('services.travel_buffer_minutes', 60);
        $this->migrator->add('services.booking_horizon_days');
    }

    public function down(): void
    {
        $this->migrator->delete('services.travel_buffer_minutes');
        $this->migrator->delete('services.booking_horizon_days');
    }
};
