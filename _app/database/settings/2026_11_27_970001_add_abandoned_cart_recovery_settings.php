<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * T-4.2.04 / ADR-0074: the one-time recovery code and the channel order of the abandoned-cart series. The code is off by default; the
 * channel order starts with e-mail only, so nothing but the mail goes out until staff add SMS or WhatsApp.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('automations.abandoned_cart_channel_order', ['email']);
        $this->migrator->add('automations.abandoned_cart_code_enabled', false);
        $this->migrator->add('automations.abandoned_cart_code_type', 'percent');
        $this->migrator->add('automations.abandoned_cart_code_percent_bp', 1000);
        $this->migrator->add('automations.abandoned_cart_code_fixed_minor', 10000);
        $this->migrator->add('automations.abandoned_cart_code_valid_hours', 72);
        $this->migrator->add('automations.abandoned_cart_code_from_step', 2);
    }

    public function down(): void
    {
        foreach (['channel_order', 'code_enabled', 'code_type', 'code_percent_bp', 'code_fixed_minor', 'code_valid_hours', 'code_from_step'] as $name) {
            $this->migrator->delete('automations.abandoned_cart_'.$name);
        }
    }
};
