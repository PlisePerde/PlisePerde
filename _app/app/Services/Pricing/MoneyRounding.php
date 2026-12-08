<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\RoundingMode;

/**
 * The single place where a ratio becomes an integer amount (FYT-07). Exact bcmath arithmetic, no float anywhere.
 */
final readonly class MoneyRounding
{
    public function __construct(private RoundingMode $mode) {}

    public static function fromConfig(): self
    {
        return new self(RoundingMode::from(config()->string('pricing.rounding_mode')));
    }

    /**
     * round(numerator / denominator) for non-negative numerator and positive denominator.
     *
     * @param  numeric-string|int  $numerator
     * @param  numeric-string|int  $denominator
     */
    public function ratio(string|int $numerator, string|int $denominator): int
    {
        $numerator = (string) $numerator;
        $denominator = (string) $denominator;

        if (str_starts_with($numerator, '-')) {
            $magnitude = substr($numerator, 1);

            return is_numeric($magnitude) ? -$this->ratio($magnitude, $denominator) : 0;
        }

        if (bccomp($denominator, '0') <= 0) {
            throw new \InvalidArgumentException('The denominator must be positive.');
        }

        $quotient = bcdiv($numerator, $denominator, 0);
        $remainder = bcsub($numerator, bcmul($quotient, $denominator, 0), 0);
        $twice = bcmul($remainder, '2', 0);
        $comparison = bccomp($twice, $denominator);

        $roundUp = match ($this->mode) {
            RoundingMode::HalfUp => $comparison >= 0,
            RoundingMode::HalfEven => $comparison > 0 || ($comparison === 0 && bcmod($quotient, '2') !== '0'),
        };

        return (int) ($roundUp ? bcadd($quotient, '1', 0) : $quotient);
    }
}
