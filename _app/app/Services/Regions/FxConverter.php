<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\FxRate;
use App\Services\Pricing\MoneyRounding;
use InvalidArgumentException;

/**
 * Converts base currency (TRY) minor units into another currency with a stored rational rate and a margin in basis points:
 * target = try × 10^(e_target − e_try) × denominator × (10000 + margin) / (numerator × 10000) (FYT-37, BLG-14…BLG-17).
 * A rate means "1 target unit = numerator / denominator TRY".
 * The margin is a markup on the FOREIGN PRICE (owner decision, ADR-0204): +200 raises it by exactly 2 %, 0 leaves the plain
 * rate untouched and a negative margin lowers it.
 */
final readonly class FxConverter
{
    public function __construct(private BaseCurrency $baseCurrency, private MoneyRounding $rounding) {}

    public function convert(int $tryMinor, string $targetCurrency, FxRate $rate, int $marginBasisPoints = 0): int
    {
        if ($targetCurrency === $this->baseCurrency->code()) {
            return $tryMinor;
        }

        if ($marginBasisPoints <= -10000) {
            throw new InvalidArgumentException('A margin of -100% or less would make the foreign price zero or negative.');
        }

        if ($rate->base_currency_code !== $targetCurrency || $rate->quote_currency_code !== $this->baseCurrency->code()) {
            throw new InvalidArgumentException('The rate does not convert the base currency into '.$targetCurrency.'.');
        }

        $targetExponent = $this->baseCurrency->exponentOf($targetCurrency);
        $tryExponent = $this->baseCurrency->exponent();
        $scale = bcpow('10', (string) abs($targetExponent - $tryExponent), 0);

        $numerator = bcmul(bcmul((string) $tryMinor, (string) $rate->rate_denominator, 0), (string) (10000 + $marginBasisPoints), 0);
        $denominator = bcmul((string) $rate->rate_numerator, '10000', 0);

        if ($targetExponent >= $tryExponent) {
            $numerator = bcmul($numerator, $scale, 0);
        } else {
            $denominator = bcmul($denominator, $scale, 0);
        }

        return $this->rounding->ratio($numerator, $denominator);
    }
}
