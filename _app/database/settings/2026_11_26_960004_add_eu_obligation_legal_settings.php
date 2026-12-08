<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * EU duties (docs/08-legal/kvkk-gdpr.md, distance-sales.md): representative, VERBIS, the product safety contact and the longest
 * time to fulfil an order. All are empty until the owner decides (Q-79…Q-81); an empty detail is never shown.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('legal.eu_representative_name');
        $this->migrator->add('legal.eu_representative_address');
        $this->migrator->add('legal.eu_representative_email');
        $this->migrator->add('legal.verbis_number');
        $this->migrator->add('legal.product_safety_operator_name');
        $this->migrator->add('legal.product_safety_operator_address');
        $this->migrator->add('legal.product_safety_operator_email');
        $this->migrator->add('legal.max_performance_days', 30);
    }
};
