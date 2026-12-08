<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\CartBasis;
use App\Data\Promotions\CartLine;
use App\Services\Cache\RequestMemo;
use App\Services\Pricing\Allocation;
use App\Services\Pricing\MoneyRounding;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The discount one promotion gives on a set of cart lines: percent (flat or tiered by quantity or amount), fixed amount, free
 * shipping (no line discount, the caller waives the shipping) and buy X get Y (the cheapest units of every X + Y are discounted),
 * and how it is shared between those lines.
 */
final readonly class PromotionCalculator
{
    private const int BASIS_POINTS = 10000;

    public function __construct(private MoneyRounding $rounding, private RequestMemo $memo) {}

    /**
     * Whether the cart meets the promotion's own requirements: amount, quantity and area, each with its lower and upper bound.
     * The area is in mm² (a requirement typed in m² is stored multiplied by `pricing.square_metre_mm2`).
     */
    public function qualifies(stdClass $promotion, CartBasis $basis): bool
    {
        $bounds = [
            [$basis->netMinor, $promotion->min_subtotal_minor ?? null, $promotion->max_subtotal_minor ?? null],
            [$basis->quantity, $promotion->min_quantity ?? null, $promotion->max_quantity ?? null],
            [$basis->areaMm2, $promotion->min_area_mm2 ?? null, $promotion->max_area_mm2 ?? null],
        ];

        foreach ($bounds as [$measured, $min, $max]) {
            if (($min !== null && $measured < (int) $min) || ($max !== null && $measured > (int) $max)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The line discount in minor units, never above the discountable net; free shipping has none.
     */
    public function discount(stdClass $promotion, CartBasis $basis): int
    {
        return array_sum($this->distribute($promotion, $basis));
    }

    /**
     * Each reached line's share of the discount, by cart position; a line without a share is absent. No line gets more than it is
     * worth (KMP-06, FYT-31). A percentage or fixed amount is spread by line amounts with the largest remainder rule (FYT-30); buy
     * X get Y stays on the lines whose cheapest units are free (KMP-07: ties go to the earlier line).
     *
     * @return array<int, int>
     */
    public function distribute(stdClass $promotion, CartBasis $basis): array
    {
        if ($basis->lines === []) {
            // A basis without lines carries only the totals (a bare check): the amount has no line to sit on.
            $total = $this->total($promotion, $basis);

            return $total === 0 ? [] : [0 => $total];
        }

        return match ($promotion->discount_type) {
            'buy_x_get_y' => $this->buyXGetYShares($promotion, $basis->lines),
            'percent', 'fixed_amount' => $this->spread($this->total($promotion, $basis), $basis->lines),
            default => [],
        };
    }

    private function total(stdClass $promotion, CartBasis $basis): int
    {
        $amount = match ($promotion->discount_type) {
            'percent' => $this->percentOf($basis->netMinor, $this->percentBasisPoints($promotion, $basis)),
            'fixed_amount' => (int) $promotion->fixed_amount_minor,
            'buy_x_get_y' => $this->percentOf($this->freeWorth($promotion, $basis->unitNetMinor), (int) ($promotion->get_discount_bp ?? self::BASIS_POINTS)),
            default => 0,
        };

        return max(0, min($amount, $basis->netMinor));
    }

    /**
     * @param  list<CartLine>  $lines
     * @return array<int, int>
     */
    private function spread(int $total, array $lines): array
    {
        $weights = array_map(static fn (CartLine $line): int => max($line->netMinor, 0), $lines);

        if ($total <= 0 || array_sum($weights) <= 0) {
            return [];
        }

        $shares = [];

        foreach (Allocation::byRatios($total, $weights) as $index => $share) {
            if ($share > 0) {
                $shares[$lines[$index]->position] = $share;
            }
        }

        return $shares;
    }

    /**
     * The free units are the cheapest ones by their price before any discount; their value is taken from what their line is worth.
     *
     * @param  list<CartLine>  $lines
     * @return array<int, int>
     */
    private function buyXGetYShares(stdClass $promotion, array $lines): array
    {
        $units = [];

        foreach ($lines as $line) {
            $value = $line->quantity > 0 ? intdiv($line->netMinor, $line->quantity) : 0;

            for ($unit = 0; $unit < $line->quantity; $unit++) {
                $units[] = [$line->unitNetMinor, $line->position, $value];
            }
        }

        usort($units, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $free = array_slice($units, 0, $this->freeUnits($promotion, count($units)));
        $worthPerLine = [];

        foreach ($free as [, $position, $value]) {
            $worthPerLine[$position] = ($worthPerLine[$position] ?? 0) + $value;
        }

        if ($worthPerLine === []) {
            return [];
        }

        $total = $this->percentOf(array_sum($worthPerLine), (int) ($promotion->get_discount_bp ?? self::BASIS_POINTS));
        ksort($worthPerLine);
        $shares = [];

        foreach (Allocation::byRatios($total, array_values($worthPerLine)) as $index => $share) {
            if ($share > 0) {
                $shares[array_keys($worthPerLine)[$index]] = $share;
            }
        }

        return $shares;
    }

    private function freeUnits(stdClass $promotion, int $units): int
    {
        $buy = (int) $promotion->buy_quantity;
        $get = (int) $promotion->get_quantity;

        return $buy + $get < 1 ? 0 : intdiv($units, $buy + $get) * $get;
    }

    /**
     * @param  list<int>  $unitPrices
     */
    private function freeWorth(stdClass $promotion, array $unitPrices): int
    {
        sort($unitPrices);

        return array_sum(array_slice($unitPrices, 0, $this->freeUnits($promotion, count($unitPrices))));
    }

    private function percentBasisPoints(stdClass $promotion, CartBasis $basis): int
    {
        if (! (bool) $promotion->is_tiered) {
            return (int) $promotion->discount_bp;
        }

        $measured = $promotion->tier_basis === 'amount' ? $basis->netMinor : $basis->quantity;

        foreach ($this->tiers($promotion) as $tier) {
            if ($tier['threshold'] <= $measured) {
                return $tier['discount_bp'];
            }
        }

        return 0;
    }

    /**
     * The tiers of a promotion, highest threshold first; a rule converted into another currency carries its own.
     *
     * @return list<array{threshold: int, discount_bp: int}>
     */
    private function tiers(stdClass $promotion): array
    {
        if (isset($promotion->tiers) && is_array($promotion->tiers)) {
            /** @var list<array{threshold: int, discount_bp: int}> $own */
            $own = $promotion->tiers;

            return $own;
        }

        return $this->memo->remember('promotion-tiers:'.$promotion->id, static fn (): array => array_values(DB::table('promotion_tiers')->where('promotion_id', $promotion->id)->orderByDesc('threshold_value')->get(['threshold_value', 'discount_bp'])
            ->map(static fn (object $tier): array => ['threshold' => (int) $tier->threshold_value, 'discount_bp' => (int) $tier->discount_bp])->all()));
    }

    /**
     * A percentage of an amount, rounded by the one configured rule (FYT-07).
     */
    private function percentOf(int $amountMinor, int $basisPoints): int
    {
        return $this->rounding->ratio(bcmul((string) $amountMinor, (string) $basisPoints, 0), self::BASIS_POINTS);
    }
}
