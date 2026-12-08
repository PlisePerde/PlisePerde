<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.brand_name', 'Plise Perde');
        $this->migrator->add('general.brand_slogan', []);
        $this->migrator->add('general.site_url', 'https://pliseperde.com');
        $this->migrator->add('general.logo');
        $this->migrator->add('general.logo_mail');
        $this->migrator->add('general.favicon');
        $this->migrator->add('general.pwa_icon');
        $this->migrator->add('general.app_short_name', 'Plise Perde');
        $this->migrator->add('general.timezone', 'Europe/Istanbul');
        $this->migrator->add('general.developer_name', 'FENETRE');
        $this->migrator->add('general.developer_url', 'https://www.fenetre.com.tr');
        $this->migrator->add('general.dealer_code_prefix', 'PP');
        $this->migrator->add('general.dealer_code_previous_prefixes', []);
        $this->migrator->add('general.dealer_code_min_digits', 3);
        $this->migrator->add('general.dealer_number_start');
    }
};
