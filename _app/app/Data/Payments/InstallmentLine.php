<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * An instalment choice ready to show: the fee is the provider's total minus the order total; the "at cash price" wording
 * is allowed only when that fee is zero (ODM-23).
 */
final readonly class InstallmentLine
{
    public function __construct(
        public int $count,
        public int $installmentAmountMinor,
        public int $totalMinor,
        public int $feeMinor,
    ) {}

    public function atCashPrice(): bool
    {
        return $this->feeMinor === 0;
    }
}
