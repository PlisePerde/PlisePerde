<?php

declare(strict_types=1);

namespace App\Data\Regions;

use InvalidArgumentException;

/**
 * One published rate: "1 unit of the currency = numerator / denominator Turkish lira" on a date (integer fraction, no floats). The lira side
 * comes from the provider (TCMB quotes against the lira), which is also the default `regions.base_currency`.
 */
final readonly class ExchangeRateQuote
{
    public function __construct(public int $numerator, public int $denominator, public string $rateDate)
    {
        if ($numerator <= 0 || $denominator <= 0) {
            throw new InvalidArgumentException('An exchange rate needs a positive numerator and denominator.');
        }
    }
}
