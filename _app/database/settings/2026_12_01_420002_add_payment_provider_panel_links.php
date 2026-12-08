<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Where the owner signs in to each card provider's merchant panel, shown as a link next to the provider's settings.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.iyzico_panel_url', 'https://merchant.iyzipay.com');
        $this->migrator->add('payments.paytr_panel_url', 'https://www.paytr.com/magaza');
    }

    public function down(): void
    {
        $this->migrator->delete('payments.iyzico_panel_url');
        $this->migrator->delete('payments.paytr_panel_url');
    }
};
