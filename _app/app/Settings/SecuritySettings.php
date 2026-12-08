<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class SecuritySettings extends Settings
{
    public string $admin_path;

    /** @phpstan-var array<int|string, mixed> */
    public array $mfa_required_roles;

    public ?int $session_lifetime_minutes = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $rate_limits;

    public int $otp_ttl_minutes;

    public int $otp_max_attempts;

    public int $otp_max_sends;

    public int $otp_send_window_minutes;

    public ?int $honeypot_min_seconds = null;

    public bool $email_verification_required;

    public bool $turnstile_enabled;

    public ?string $turnstile_site_key = null;

    public ?string $turnstile_secret_key = null;

    public ?int $upload_max_kilobytes = null;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $allowed_upload_mimes = null;

    public bool $svg_upload_enabled;

    public string $security_contact;

    /**
     * The size limit the admin upload fields show: the setting, or the config default while the setting is empty.
     */
    public function uploadFieldLimitKilobytes(): int
    {
        return $this->upload_max_kilobytes ?? config()->integer('uploads.default_max_kilobytes');
    }

    public static function group(): string
    {
        return 'security';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'turnstile_secret_key',
        ];
    }
}
