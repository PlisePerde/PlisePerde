<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * CK-028: four optional SMS notices (return status, payment failed, order in production, delivery date changed) cost money per message,
 * so each starts switched off; and the DKIM selector the deliverability card looks up.
 */
return new class extends SettingsMigration
{
    private const array SMS_SWITCHES = ['sms_return_status_enabled', 'sms_payment_failed_enabled', 'sms_in_production_enabled', 'sms_delivery_date_changed_enabled'];

    public function up(): void
    {
        foreach (self::SMS_SWITCHES as $name) {
            $this->migrator->add('messaging.'.$name, false);
        }

        $this->migrator->add('messaging.mail_dkim_selector');
    }

    public function down(): void
    {
        foreach ([...self::SMS_SWITCHES, 'mail_dkim_selector'] as $name) {
            $this->migrator->delete('messaging.'.$name);
        }
    }
};
