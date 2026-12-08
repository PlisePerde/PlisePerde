<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Whether product, catalogue and showroom pages print VAT words beside their prices. Off by the owner's decision (29.11.2026):
 * the cart and the checkout state the VAT. One switch brings the words back.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('tax.show_vat_notice_in_catalog', false);
    }
};
