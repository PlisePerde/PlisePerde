<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class MessagingSettings extends Settings
{
    public bool $mail_enabled;

    public bool $sms_enabled;

    public bool $whatsapp_enabled;

    public string $mail_from_address;

    public string $mail_from_name;

    /** @phpstan-var array<int|string, mixed> */
    public array $smtp_credentials;

    public string $sms_provider;

    public ?string $netgsm_username = null;

    public ?string $netgsm_password = null;

    public ?string $netgsm_webhook_secret = null;

    public ?string $email_webhook_secret = null;

    public ?string $email_webhook_secret_previous = null;

    public ?string $sms_sender_header = null;

    public string $netgsm_mode;

    public ?bool $sms_otp_enabled = null;

    public ?int $sms_balance_alert_threshold = null;

    public bool $iys_enabled;

    public ?string $iys_brand_code = null;

    public ?string $iys_provider = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $iys_credentials;

    public ?string $whatsapp_business_account_id = null;

    public ?string $whatsapp_phone_number_id = null;

    public ?string $whatsapp_access_token = null;

    public ?string $whatsapp_app_secret = null;

    public ?string $whatsapp_app_secret_previous = null;

    public ?string $whatsapp_webhook_verify_token = null;

    /** Notifications of the store app (spec 092); APNs identifies the app by team, key and bundle, and signs with the private key (a .p8 file's text). */
    public bool $push_enabled;

    public ?string $apns_team_id = null;

    public ?string $apns_key_id = null;

    public ?string $apns_bundle_id = null;

    public ?string $apns_private_key = null;

    public string $quiet_hours_start;

    public string $quiet_hours_end;

    public ?int $daily_automated_message_cap = null;

    public ?string $channel_fallback = null;

    /** The sender-domain checks are made at the DNS host; the manager records their state here (`ok`, `pending`, `missing`). */
    public ?string $mail_spf_status = null;

    public ?string $mail_dkim_status = null;

    public ?string $mail_dmarc_status = null;

    /** The name before `._domainkey` that the DKIM record of the sender domain lives under (the e-mail service tells it); empty tries the common ones. */
    public ?string $mail_dkim_selector = null;

    public int $mail_health_window_days;

    public int $mail_bounce_alert_permille;

    public int $mail_complaint_alert_permille;

    /** Optional SMS notices cost money per message, so each is switched off until a manager turns it on (CK-028). */
    public bool $sms_return_status_enabled;

    public bool $sms_payment_failed_enabled;

    public bool $sms_in_production_enabled;

    public bool $sms_delivery_date_changed_enabled;

    public static function group(): string
    {
        return 'messaging';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'smtp_credentials',
            'netgsm_username',
            'netgsm_password',
            'netgsm_webhook_secret',
            'email_webhook_secret',
            'email_webhook_secret_previous',
            'iys_brand_code',
            'iys_credentials',
            'apns_private_key',
            'whatsapp_access_token',
            'whatsapp_app_secret',
            'whatsapp_app_secret_previous',
            'whatsapp_webhook_verify_token',
        ];
    }
}
