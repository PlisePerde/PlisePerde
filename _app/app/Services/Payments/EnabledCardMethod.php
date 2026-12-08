<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Settings\PaymentSettings;

/**
 * Which card provider the shop takes payments through right now: PayTR when it is on and has all its keys, otherwise iyzico when
 * it is on and has its keys; null when neither is ready. The storefront checkout and every other card payment screen read the same answer.
 */
final readonly class EnabledCardMethod
{
    public function __construct(private PaymentSettings $settings) {}

    public function current(): ?PaymentMethod
    {
        $settings = $this->settings;

        if ($settings->paytr_enabled && ! in_array('', [(string) $settings->paytr_merchant_id, (string) $settings->paytr_merchant_key, (string) $settings->paytr_merchant_salt], true)) {
            return PaymentMethod::Paytr;
        }

        if ($settings->iyzico_enabled && ! in_array('', [(string) $settings->iyzico_api_key, (string) $settings->iyzico_secret_key], true)) {
            return PaymentMethod::Iyzico;
        }

        return null;
    }
}
