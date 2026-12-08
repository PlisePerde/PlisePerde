<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\CartBasis;
use App\Data\Promotions\CartLine;
use App\Data\Promotions\CouponDiscount;
use App\Data\Promotions\PromotionCandidate;
use App\Enums\PromotionLevel;
use App\Enums\PromotionPriceBasis;
use Illuminate\Support\Facades\Log;

/**
 * Decides which of the promotions a cart qualifies for apply and what each takes off, without reading or writing anything but the
 * tiers of a rule:
 * - promotions combine only when every one of them allows it (KMP-13); otherwise the choice that lowers the amount to pay the most,
 *   shipping included, wins, and a tie goes to the one that ends first, then the older one (KMP-14);
 * - the fixed order is product discounts, then cart discounts, then free shipping (KMP-15, FYT-29); a cart discount skips lines a
 *   product discount already lowered unless it includes them, and then measures them as it says (KMP-10);
 * - no line goes below zero (KMP-06): a promotion that would take more from a line than earlier stages left of it is not applied
 *   to this cart, and the reason is logged (FYT-31). One promotion alone is already capped at what it is measured on.
 */
final readonly class CampaignResolver
{
    public function __construct(private PromotionCalculator $calculator) {}

    /**
     * @param  list<PromotionCandidate>  $candidates
     * @return list<CouponDiscount> the applied promotions; discounts with no effect are left out
     */
    public function resolve(array $candidates, int $shippingMinor): array
    {
        $best = null;

        foreach ($this->options($candidates) as $option) {
            $applied = $this->apply($option);
            $worth = $this->worth($applied, $shippingMinor);

            if ($applied === [] || $worth <= 0 && ! array_any($applied, static fn (CouponDiscount $discount): bool => $discount->freeShipping)) {
                continue;
            }

            $rank = [$worth, ...$this->tieBreak($option)];

            if ($best === null || $this->ranksHigher($rank, $best[0])) {
                $best = [$rank, $applied];
            }
        }

        return $best[1] ?? [];
    }

    /**
     * What one promotion alone would take off the cart.
     */
    public function alone(PromotionCandidate $candidate): ?CouponDiscount
    {
        return $this->apply([$candidate])[0] ?? null;
    }

    /**
     * Every way the candidates may apply: all the combinable ones together, or any one that does not combine alone.
     *
     * @param  list<PromotionCandidate>  $candidates
     * @return list<list<PromotionCandidate>>
     */
    private function options(array $candidates): array
    {
        $combinable = array_values(array_filter($candidates, static fn (PromotionCandidate $candidate): bool => $candidate->combinable));
        $options = $combinable === [] ? [] : [$combinable];

        foreach ($candidates as $candidate) {
            if (! $candidate->combinable) {
                $options[] = [$candidate];
            }
        }

        return $options;
    }

    /**
     * @param  list<PromotionCandidate>  $set
     * @return list<CouponDiscount>
     */
    private function apply(array $set): array
    {
        usort($set, static fn (PromotionCandidate $a, PromotionCandidate $b): int => $a->id() <=> $b->id());
        $remaining = [];

        foreach ($set as $candidate) {
            foreach ($candidate->reached->lines as $line) {
                $remaining[$line->position] = $line->netMinor;
            }
        }

        $shares = [];
        $productDiscounted = [];

        foreach ($set as $candidate) {
            if ($candidate->level !== PromotionLevel::Product) {
                continue;
            }

            $lines = array_map(static fn (CartLine $line): CartLine => $line->worth($remaining[$line->position]), $candidate->reached->lines);
            $shares[$candidate->id()] = $this->take($candidate, CartBasis::fromLines($lines), $remaining);

            foreach (array_keys($shares[$candidate->id()]) as $position) {
                $productDiscounted[$position] = true;
            }
        }

        // Cart discounts are all measured on the cart as the product discounts left it, never on one another.
        $afterProducts = $remaining;

        foreach ($set as $candidate) {
            if ($candidate->level !== PromotionLevel::Cart) {
                continue;
            }

            $lines = [];

            foreach ($candidate->reached->lines as $line) {
                if (! $candidate->includesDiscounted && isset($productDiscounted[$line->position])) {
                    continue;
                }

                $lines[] = $line->worth($candidate->priceBasis === PromotionPriceBasis::ListPrice ? $line->netMinor : $afterProducts[$line->position]);
            }

            $shares[$candidate->id()] = $this->take($candidate, $candidate->reached->lines === [] ? $candidate->reached : CartBasis::fromLines($lines), $remaining);
        }

        return $this->discounts($set, $shares);
    }

    /**
     * @param  array<int, int>  $remaining  what is left of each line; lowered by what is taken
     * @return array<int, int> the taken amount by position; empty when the promotion is refused for this cart
     */
    private function take(PromotionCandidate $candidate, CartBasis $basis, array &$remaining): array
    {
        $shares = $this->calculator->distribute($candidate->rule, $basis);

        foreach ($shares as $position => $share) {
            $left = $remaining[$position] ?? $basis->netMinor;

            if ($share > $left) {
                Log::info('A promotion was not applied: its discount would exceed what is left of a cart line (FYT-31).', ['promotion_id' => $candidate->id(), 'position' => $position, 'discount' => $share, 'left' => $left]);

                return [];
            }
        }

        foreach ($shares as $position => $share) {
            $remaining[$position] = ($remaining[$position] ?? $basis->netMinor) - $share;
        }

        return array_filter($shares);
    }

    /**
     * @param  list<PromotionCandidate>  $set
     * @param  array<int, array<int, int>>  $shares  promotion id => position => amount
     * @return list<CouponDiscount>
     */
    private function discounts(array $set, array $shares): array
    {
        $applied = [];
        $shippingWaived = false;

        foreach ($set as $candidate) {
            $own = $shares[$candidate->id()] ?? [];
            // The shipping is waived once, whichever free shipping promotion of the set comes first.
            $freeShipping = $candidate->freeShipping && ! $shippingWaived;
            $shippingWaived = $shippingWaived || $freeShipping;

            if ($own === [] && ! $freeShipping) {
                continue;
            }

            $applied[] = new CouponDiscount($candidate->id(), $candidate->codeId, $candidate->codeKey, array_sum($own), $candidate->combinable, $freeShipping, $candidate->retailLinesOnly, $candidate->targeted ? $candidate->reached->positions() : null, $candidate->reached->lines === [] ? [] : $own, $candidate->offerId());
        }

        return $applied;
    }

    /**
     * @param  list<CouponDiscount>  $applied
     */
    private function worth(array $applied, int $shippingMinor): int
    {
        return array_sum(array_map(static fn (CouponDiscount $discount): int => $discount->discountMinor + ($discount->freeShipping ? $shippingMinor : 0), $applied));
    }

    /**
     * @param  list<PromotionCandidate>  $set
     * @return array{0: string, 1: int} the earliest end of the set (never ending last), then its oldest promotion
     */
    private function tieBreak(array $set): array
    {
        $ends = array_filter(array_map(static fn (PromotionCandidate $candidate): ?string => $candidate->endsAt(), $set));

        return [$ends === [] ? '9999' : min($ends), (int) array_reduce($set, static fn (?int $oldest, PromotionCandidate $candidate): int => $oldest === null ? $candidate->id() : min($oldest, $candidate->id()))];
    }

    /**
     * @param  array{0: int, 1: string, 2: int}  $rank
     * @param  array{0: int, 1: string, 2: int}  $other
     */
    private function ranksHigher(array $rank, array $other): bool
    {
        if ($rank[0] !== $other[0]) {
            return $rank[0] > $other[0];
        }

        return [$rank[1], $rank[2]] < [$other[1], $other[2]];
    }
}
