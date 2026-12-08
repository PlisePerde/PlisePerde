<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('regions.base_currency', 'TRY');
        $this->migrator->add('regions.default_country', 'TR');
        $this->migrator->add('regions.default_phone_country', 'TR');
        $this->migrator->add('regions.detection_order', ['saved_address', 'ip_country', 'manual']);
        $this->migrator->add('regions.region_estimation_enabled', true);
        $this->migrator->add('regions.fx_provider', 'tcmb_evds');
        $this->migrator->add('regions.fx_rate_type');
        $this->migrator->add('regions.fx_margin_basis_points', 0);
        $this->migrator->add('regions.fx_rounding_rule', 'none');
        $this->migrator->add('regions.fx_update_time', '15:35');
        $this->migrator->add('regions.fx_stale_after_hours', 72);
    }
};
