<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The manufacturer's electronic address next to the postal one: product safety information asks for both (H-04).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('legal.product_manufacturer_email');
    }

    public function down(): void
    {
        $this->migrator->delete('legal.product_manufacturer_email');
    }
};
