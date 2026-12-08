<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Spec 070 (ADR-0751): beside a "+ VAT" price the card and the product page also state the amount with VAT. On by default.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('tax.show_gross_beside_net', true);
    }
};
