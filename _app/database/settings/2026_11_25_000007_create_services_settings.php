<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('services.service_provinces', [34, 41, 54, 81, 14]);
        $this->migrator->add('services.excluded_districts', []);
        $this->migrator->add('services.installation_enabled', true);
        $this->migrator->add('services.measurement_enabled', true);
        $this->migrator->add('services.appointment_slot_minutes');
        $this->migrator->add('services.appointment_lead_days');
        $this->migrator->add('services.customer_cancel_cutoff_hours');
        $this->migrator->add('services.installation_min_photos', 1);
        $this->migrator->add('services.sample_enabled');
        $this->migrator->add('services.sample_fee_minor');
        $this->migrator->add('services.sample_max_per_order');
    }
};
