<?php

declare(strict_types=1);

namespace App\Data\Regions;

final readonly class TaxLine
{
    public function __construct(
        public string $taxCode,
        public int $rateNumerator,
        public int $rateDenominator,
        public int $taxMinor,
    ) {}

    /**
     * Whether two lines charge the same fraction, however it is written (20/100 and 1/5 are one rate).
     */
    public function hasSameRateAs(self $other): bool
    {
        return bccomp(bcmul((string) $this->rateNumerator, (string) $other->rateDenominator, 0), bcmul((string) $other->rateNumerator, (string) $this->rateDenominator, 0), 0) === 0;
    }
}
