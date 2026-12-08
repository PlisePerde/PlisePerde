<?php

declare(strict_types=1);

namespace App\Data\Measurement;

use App\Data\Pricing\ValidConfiguration;

/**
 * One order line priced again at the size the team measured (all money in minor units of the order currency).
 */
final readonly class RepricedLine
{
    /**
     * @param  array<string, mixed>  $breakdown  the new price breakdown snapshot
     * @param  ValidConfiguration  $configuration  the validated configuration at the new size (resolves the recipe again)
     */
    public function __construct(
        public int $orderItemId,
        public int $widthMm,
        public int $heightMm,
        public int $billableAreaMm2,
        public int $unitNetMinor,
        public int $subtotalMinor,
        public int $discountMinor,
        public int $netMinor,
        public int $taxMinor,
        public int $totalMinor,
        public int $oldTotalMinor,
        public int $oldTaxMinor,
        public int $oldSubtotalMinor,
        public int $oldDiscountMinor,
        public int $taxRateNumerator,
        public int $taxRateDenominator,
        public string $taxCode,
        public array $breakdown,
        public ValidConfiguration $configuration,
    ) {}

    public function deltaTotalMinor(): int
    {
        return $this->totalMinor - $this->oldTotalMinor;
    }

    public function deltaTaxMinor(): int
    {
        return $this->taxMinor - $this->oldTaxMinor;
    }
}
