<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('tax.prices_include_tax', true);
        $this->migrator->add('tax.show_vat_notice', true);
    }
};
