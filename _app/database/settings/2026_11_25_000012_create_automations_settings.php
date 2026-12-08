<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('automations.back_in_stock_enabled');
        $this->migrator->add('automations.abandoned_cart_enabled');
        $this->migrator->add('automations.abandoned_cart_offsets_hours', [1, 24, 72]);
        $this->migrator->add('automations.abandoned_cart_link_ttl_days');
        $this->migrator->add('automations.abandoned_cart_attribution_days');
        $this->migrator->add('automations.review_invite_enabled');
        $this->migrator->add('automations.review_invite_delay_days', 3);
        $this->migrator->add('automations.review_link_ttl_days');
        $this->migrator->add('automations.low_rating_alert_threshold', 2);
        $this->migrator->add('automations.bank_transfer_reminder_enabled');
        $this->migrator->add('automations.bank_transfer_reminder_offsets_hours');
        $this->migrator->add('automations.appointment_reminder_hours');
        $this->migrator->add('automations.retry_backoff_minutes', [1, 5, 30]);
        $this->migrator->add('automations.low_stock_enabled');
        $this->migrator->add('automations.low_stock_threshold');
        $this->migrator->add('automations.low_stock_critical_percent', 25);
    }
};
