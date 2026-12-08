<?php

declare(strict_types=1);

namespace App\Data\Invoicing;

/**
 * One line of a legal document. Amounts are minor units; `netMinor` is the whole line without tax and `taxMinor` its tax,
 * so the lines of a request add up to the document total exactly.
 */
final readonly class InvoiceLine
{
    private const int PERCENT = 100;

    public function __construct(
        public string $code,
        public string $name,
        public int $quantity,
        public int $netMinor,
        public int $taxMinor,
        public int $rateNumerator,
        public int $rateDenominator,
    ) {}

    /**
     * The tax rate as a percentage, e.g. 20 or 1.5.
     */
    public function ratePercent(): int|float
    {
        if ($this->rateDenominator === 0) {
            return 0;
        }

        $scaled = $this->rateNumerator * self::PERCENT;

        return $scaled % $this->rateDenominator === 0 ? intdiv($scaled, $this->rateDenominator) : $scaled / $this->rateDenominator;
    }
}
