<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\SizeLimits;
use App\Models\Product;

/**
 * The single place that computes the size window (Q-45: limits are per product and per mechanism or other option, never per fabric
 * by themselves). The product columns are the base; each limit row of a chosen option narrows it, so the result is the
 * intersection (KAT-27). The wizard shows it and ConfigurationValidator enforces it, so both always agree.
 */
final readonly class EffectiveSizeLimits
{
    public function __construct(private PricingReads $reads) {}

    /**
     * @param  array<int, int>  $optionIds  the chosen option ids
     */
    public function for(Product $product, array $optionIds): SizeLimits
    {
        $minWidth = $product->min_width_mm;
        $maxWidth = $product->max_width_mm;
        $minHeight = $product->min_height_mm;
        $maxHeight = $product->max_height_mm;
        $maxArea = null;

        if ($optionIds !== []) {
            foreach ($this->reads->dimensionLimits($product->id, $optionIds) as $limit) {
                $minWidth = $this->narrow($minWidth, $limit->min_width_mm, higher: true);
                $maxWidth = $this->narrow($maxWidth, $limit->max_width_mm, higher: false);
                $minHeight = $this->narrow($minHeight, $limit->min_height_mm, higher: true);
                $maxHeight = $this->narrow($maxHeight, $limit->max_height_mm, higher: false);
                $maxArea = $this->narrow($maxArea, $limit->max_area_mm2, higher: false);
            }
        }

        return new SizeLimits($minWidth, $maxWidth, $minHeight, $maxHeight, $maxArea);
    }

    private function narrow(?int $current, ?int $candidate, bool $higher): ?int
    {
        if ($candidate === null) {
            return $current;
        }

        if ($current === null) {
            return $candidate;
        }

        return $higher ? max($current, $candidate) : min($current, $candidate);
    }
}
