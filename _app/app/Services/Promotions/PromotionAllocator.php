<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\CouponDiscount;
use App\Services\Pricing\Allocation;

/**
 * The amount every applied promotion takes off each cart line. A resolved promotion names its own line shares; a discount without
 * them (an amount only) is spread by line amount: services never take a share, a targeted promotion reaches only its lines, and a
 * promotion that does not combine with the dealer discount skips every line that already carries one (B2B-16).
 */
final readonly class PromotionAllocator
{
    /**
     * @param  list<CouponDiscount>  $applied
     * @param  list<array{net: int, discountable: bool, dealer: bool}>  $lines  in cart order
     * @return list<int> the discount of each line, in the same order
     */
    public function allocate(array $applied, array $lines): array
    {
        $shares = array_fill(0, count($lines), 0);

        foreach ($applied as $promotion) {
            foreach ($this->sharesOf($promotion, $lines) as $position => $share) {
                $shares[$position] += $share;
            }
        }

        return array_values($shares);
    }

    /**
     * @param  list<array{net: int, discountable: bool, dealer: bool}>  $lines
     * @return array<int, int> position => amount
     */
    public function sharesOf(CouponDiscount $promotion, array $lines): array
    {
        if ($promotion->discountMinor <= 0) {
            return [];
        }

        if ($promotion->lineShares !== []) {
            return $promotion->lineShares;
        }

        $weights = [];

        foreach ($lines as $position => $line) {
            $targeted = $promotion->linePositions === null || in_array($position, $promotion->linePositions, true);
            $weights[] = $targeted && $line['discountable'] && (! $promotion->retailLinesOnly || ! $line['dealer']) ? max($line['net'], 0) : 0;
        }

        return array_sum($weights) <= 0 ? [] : array_filter(Allocation::byRatios($promotion->discountMinor, $weights));
    }
}
