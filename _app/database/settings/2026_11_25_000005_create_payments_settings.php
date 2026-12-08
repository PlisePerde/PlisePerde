<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.iyzico_enabled', false);
        $this->migrator->add('payments.iyzico_mode', 'sandbox');
        $this->migrator->addEncrypted('payments.iyzico_api_key');
        $this->migrator->addEncrypted('payments.iyzico_secret_key');
        $this->migrator->add('payments.paytr_enabled', false);
        $this->migrator->add('payments.paytr_mode', 'sandbox');
        $this->migrator->addEncrypted('payments.paytr_merchant_id');
        $this->migrator->addEncrypted('payments.paytr_merchant_key');
        $this->migrator->addEncrypted('payments.paytr_merchant_salt');
        $this->migrator->add('payments.bank_transfer_enabled', true);
        $this->migrator->add('payments.bank_transfer_accounts', []);
        $this->migrator->add('payments.bank_transfer_timeout_hours', 24);
        $this->migrator->add('payments.bank_transfer_max_extension_hours', 24);
        $this->migrator->add('payments.receipt_max_kilobytes', 5120);
        $this->migrator->add('payments.receipt_review_hours', 24);
        $this->migrator->add('payments.card_reservation_minutes', 30);
        $this->migrator->add('payments.reconcile_unknown_minutes', 5);
        $this->migrator->add('payments.unknown_max_attempts', 12);
        $this->migrator->add('payments.installment_display_enabled');
        $this->migrator->add('payments.installment_cache_minutes', 60);
        $this->migrator->add('payments.cash_on_delivery_enabled', false);
        $this->migrator->add('payments.cash_on_delivery_fee_minor', 0);
        $this->migrator->add('payments.cash_on_delivery_product_types', ['standard', 'fabric_sample']);
        $this->migrator->add('payments.cash_on_delivery_confirmation_hours', 24);
        $this->migrator->add('payments.cash_on_delivery_block_after_refusals', 1);
        $this->migrator->add('payments.whatsapp_order_enabled', false);
    }
};
