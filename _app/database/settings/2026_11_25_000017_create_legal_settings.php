<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('legal.company_title');
        $this->migrator->add('legal.tax_office');
        $this->migrator->add('legal.tax_number');
        $this->migrator->add('legal.mersis_number');
        $this->migrator->add('legal.trade_registry_number');
        $this->migrator->add('legal.chamber_name', []);
        $this->migrator->add('legal.etbis_code');
        $this->migrator->add('legal.etbis_verification_url');
        $this->migrator->add('legal.etbis_badge_image');
        $this->migrator->add('legal.kep_address');
        $this->migrator->add('legal.show_tax_id_in_schema', false);
        $this->migrator->add('legal.cookie_consent_version', 1);
        $this->migrator->add('legal.cookie_consent_ttl_days');
        $this->migrator->add('legal.export_link_ttl_hours', 24);
    }
};
