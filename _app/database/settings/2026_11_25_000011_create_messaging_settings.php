<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('messaging.mail_enabled', true);
        $this->migrator->add('messaging.sms_enabled', false);
        $this->migrator->add('messaging.whatsapp_enabled', false);
        $this->migrator->add('messaging.mail_from_address', 'info@pliseperde.com');
        $this->migrator->add('messaging.mail_from_name', 'Plise Perde');
        $this->migrator->addEncrypted('messaging.smtp_credentials', []);
        $this->migrator->add('messaging.sms_provider', 'netgsm');
        $this->migrator->addEncrypted('messaging.netgsm_username');
        $this->migrator->addEncrypted('messaging.netgsm_password');
        $this->migrator->add('messaging.sms_sender_header');
        $this->migrator->add('messaging.sms_otp_enabled');
        $this->migrator->add('messaging.sms_balance_alert_threshold');
        $this->migrator->add('messaging.iys_enabled', false);
        $this->migrator->addEncrypted('messaging.iys_brand_code');
        $this->migrator->add('messaging.iys_provider');
        $this->migrator->addEncrypted('messaging.iys_credentials', []);
        $this->migrator->add('messaging.whatsapp_business_account_id');
        $this->migrator->add('messaging.whatsapp_phone_number_id');
        $this->migrator->addEncrypted('messaging.whatsapp_access_token');
        $this->migrator->addEncrypted('messaging.whatsapp_app_secret');
        $this->migrator->addEncrypted('messaging.whatsapp_webhook_verify_token');
        $this->migrator->add('messaging.quiet_hours_start', '22:00');
        $this->migrator->add('messaging.quiet_hours_end', '08:00');
        $this->migrator->add('messaging.daily_automated_message_cap');
        $this->migrator->add('messaging.channel_fallback');
    }
};
