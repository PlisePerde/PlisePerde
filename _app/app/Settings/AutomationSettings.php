<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class AutomationSettings extends Settings
{
    public ?bool $back_in_stock_enabled = null;

    public ?bool $abandoned_cart_enabled = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $abandoned_cart_offsets_hours;

    public ?int $abandoned_cart_link_ttl_days = null;

    public ?int $abandoned_cart_attribution_days = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $abandoned_cart_channel_order;

    public bool $abandoned_cart_code_enabled;

    public string $abandoned_cart_code_type;

    public int $abandoned_cart_code_percent_basis_points;

    public int $abandoned_cart_code_fixed_minor;

    public int $abandoned_cart_code_valid_hours;

    public int $abandoned_cart_code_from_step;

    public ?bool $review_invite_enabled = null;

    public int $review_invite_delay_days;

    public ?int $review_link_ttl_days = null;

    public int $low_rating_alert_threshold;

    public ?bool $bank_transfer_reminder_enabled = null;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $bank_transfer_reminder_offsets_hours = null;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $appointment_reminder_hours = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $retry_backoff_minutes;

    public ?bool $low_stock_enabled = null;

    public ?int $low_stock_threshold = null;

    public int $low_stock_critical_percent;

    public bool $low_stock_mail_enabled;

    public bool $staff_mail_new_order_enabled;

    public bool $staff_mail_new_contact_enabled;

    public bool $staff_mail_new_dealer_application_enabled;

    public bool $staff_mail_new_return_enabled;

    public bool $staff_mail_pending_transfer_enabled;

    public bool $staff_mail_low_rating_enabled;

    public static function group(): string
    {
        return 'automations';
    }
}
