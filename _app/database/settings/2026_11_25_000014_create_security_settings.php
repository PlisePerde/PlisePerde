<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('security.admin_path', 'admin');
        $this->migrator->add('security.mfa_required_roles', ['super_admin', 'admin', 'sales', 'workshop', 'accounting', 'content_editor', 'installer']);
        $this->migrator->add('security.session_lifetime_minutes');
        $this->migrator->add('security.rate_limits', [
            'login' => [
                'max' => 5,
                'decay_seconds' => 60,
            ],
            'password_reset' => [
                'max' => 3,
                'decay_seconds' => 900,
            ],
            'register' => [
                'max' => 5,
                'decay_seconds' => 3600,
            ],
            'coupon' => [
                'max' => 10,
                'decay_seconds' => 600,
            ],
            'search' => [
                'max' => 60,
                'decay_seconds' => 60,
            ],
            'forms' => [
                'max' => 5,
                'decay_seconds' => 600,
            ],
            'order_lookup' => [
                'max' => 5,
                'decay_seconds' => 900,
            ],
            'wizard_price' => [
                'max' => 60,
                'decay_seconds' => 60,
            ],
            'api' => [
                'max' => 60,
                'decay_seconds' => 60,
            ],
            'webhooks' => [
                'max' => 300,
                'decay_seconds' => 60,
            ],
            'csp_report' => [
                'max' => 30,
                'decay_seconds' => 60,
            ],
        ]);
        $this->migrator->add('security.otp_ttl_minutes', 10);
        $this->migrator->add('security.otp_max_attempts', 5);
        $this->migrator->add('security.otp_max_sends', 3);
        $this->migrator->add('security.otp_send_window_minutes', 10);
        $this->migrator->add('security.honeypot_min_seconds');
        $this->migrator->add('security.turnstile_enabled', false);
        $this->migrator->add('security.turnstile_site_key');
        $this->migrator->addEncrypted('security.turnstile_secret_key');
        $this->migrator->add('security.upload_max_kilobytes');
        $this->migrator->add('security.allowed_upload_mimes');
        $this->migrator->add('security.svg_upload_enabled', false);
        $this->migrator->add('security.security_contact', 'info@pliseperde.com');
    }
};
