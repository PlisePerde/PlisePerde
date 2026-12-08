<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\InstallmentProvider;
use App\Data\Payments\InstallmentOption;
use App\Services\Regions\BaseCurrency;

/**
 * Gives the storefront the instalment table of iyzico (ODM-22). iyzico answers only for a card BIN, so a question without one
 * (the product page) has no table until the shop decides how to show a general one.
 */
final readonly class IyzicoInstallmentProvider implements InstallmentProvider
{
    public function __construct(private IyzicoCheckoutProvider $iyzico, private BaseCurrency $baseCurrency) {}

    /**
     * @return list<InstallmentOption>
     */
    public function options(int $amountMinor, string $currencyCode, ?string $bin = null): array
    {
        if ($bin === null || $currencyCode !== $this->baseCurrency->code()) {
            return [];
        }

        return $this->iyzico->installmentOptions($bin, $amountMinor);
    }
}
