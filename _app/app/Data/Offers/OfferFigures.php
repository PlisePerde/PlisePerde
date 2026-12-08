<?php

declare(strict_types=1);

namespace App\Data\Offers;

/**
 * Funnel figures of one offer or of all offers over a period.
 */
final readonly class OfferFigures
{
    private const int BASIS_POINTS = 10000;

    /**
     * @param  array<string, int>  $revenueMinor  currency => net revenue of the lines the offer brought
     */
    public function __construct(public int $impressions = 0, public int $addToCarts = 0, public int $orders = 0, public array $revenueMinor = []) {}

    public function plus(self $other): self
    {
        $revenue = $this->revenueMinor;

        foreach ($other->revenueMinor as $currency => $minor) {
            $revenue[$currency] = ($revenue[$currency] ?? 0) + $minor;
        }

        return new self($this->impressions + $other->impressions, $this->addToCarts + $other->addToCarts, $this->orders + $other->orders, $revenue);
    }

    /**
     * Orders per show in basis points; null while nothing was shown.
     */
    public function conversionBasisPoints(): ?int
    {
        return $this->impressions === 0 ? null : intdiv($this->orders * self::BASIS_POINTS * 2 + $this->impressions, 2 * $this->impressions);
    }
}
