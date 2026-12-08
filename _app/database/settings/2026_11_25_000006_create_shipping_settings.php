<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('shipping.enabled_carriers', []);
        $this->migrator->addEncrypted('shipping.carrier_credentials', []);
        $this->migrator->add('shipping.free_shipping_thresholds');
        $this->migrator->add('shipping.desi_divisor', 3000);
        $this->migrator->add('shipping.package_allowance_mm');
        $this->migrator->add('shipping.max_package_length_mm');
        $this->migrator->add('shipping.oversize_fee_minor', 0);
        $this->migrator->add('shipping.quote_ttl_minutes', 30);
        $this->migrator->add('shipping.sample_envelope_carrier');
        $this->migrator->add('shipping.sample_envelope_fees');
        $this->migrator->add('shipping.tracking_poll_minutes');
        $this->migrator->add('shipping.tracking_max_days', 30);
    }
};
