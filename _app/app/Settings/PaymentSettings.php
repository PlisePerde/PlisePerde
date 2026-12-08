<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class PaymentSettings extends Settings
{
    public bool $iyzico_enabled;

    public string $iyzico_mode;

    public ?string $iyzico_panel_url = null;

    public ?string $iyzico_api_key = null;

    public ?string $iyzico_secret_key = null;

    public bool $paytr_enabled;

    public string $paytr_mode;

    public ?string $paytr_panel_url = null;

    public ?string $paytr_merchant_id = null;

    public ?string $paytr_merchant_key = null;

    public ?string $paytr_merchant_salt = null;

    public bool $bank_transfer_enabled;

    /** @phpstan-var array<int|string, mixed> */
    public array $bank_transfer_accounts;

    public int $bank_transfer_timeout_hours;

    /** Whole percent of the total a transfer must reach to be accepted as a deposit; empty means none (TD-008). */
    public ?int $bank_transfer_deposit_percent = null;

    public int $bank_transfer_max_extension_hours;

    /** STK-24: the extension action is offered only after the owner decides Q-58. */
    public bool $bank_transfer_extension_enabled;

    public int $receipt_max_kilobytes;

    public int $receipt_review_hours;

    public int $declaration_grace_hours;

    public int $card_reservation_minutes;

    public int $reconcile_unknown_minutes;

    public int $unknown_max_attempts;

    public ?bool $installment_display_enabled = null;

    public int $installment_cache_minutes;

    public bool $cash_on_delivery_enabled;

    public int $cash_on_delivery_fee_minor;

    /** @phpstan-var array<int|string, mixed> */
    public array $cash_on_delivery_product_types;

    public int $cash_on_delivery_confirmation_hours;

    public int $cash_on_delivery_block_after_refusals;

    public bool $whatsapp_order_enabled;

    public static function group(): string
    {
        return 'payments';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'iyzico_api_key',
            'iyzico_secret_key',
            'paytr_merchant_id',
            'paytr_merchant_key',
            'paytr_merchant_salt',
        ];
    }
}
