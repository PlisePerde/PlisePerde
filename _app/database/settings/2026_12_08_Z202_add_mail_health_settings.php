<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * CK-028: what the deliverability card of the notification templates shows. The sender-domain checks (SPF, DKIM, DMARC)
 * are done at the DNS host, so the manager records their state here; the card never looks DNS up. Rates are per thousand sent messages.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('messaging.mail_spf_status');
        $this->migrator->add('messaging.mail_dkim_status');
        $this->migrator->add('messaging.mail_dmarc_status');
        $this->migrator->add('messaging.mail_health_window_days', 30);
        $this->migrator->add('messaging.mail_bounce_alert_permille', 20);
        $this->migrator->add('messaging.mail_complaint_alert_permille', 1);
    }

    public function down(): void
    {
        foreach (['mail_spf_status', 'mail_dkim_status', 'mail_dmarc_status', 'mail_health_window_days', 'mail_bounce_alert_permille', 'mail_complaint_alert_permille'] as $name) {
            $this->migrator->delete('messaging.'.$name);
        }
    }
};
