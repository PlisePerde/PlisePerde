<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Payments\InstallmentOption;

/**
 * The instalment table of a card provider, asked live for an amount (ODM-22): count, instalment amount, total and fee per option.
 * The card number never reaches the shop, so without a BIN the answer is the provider's general table for the amount.
 */
interface InstallmentProvider
{
    /**
     * @return list<InstallmentOption> single payment (count 1) included, ordered by count
     */
    public function options(int $amountMinor, string $currencyCode, ?string $bin = null): array;
}
