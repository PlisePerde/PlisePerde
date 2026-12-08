<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\BillableSize;
use App\Models\Product;
use App\Settings\PricingSettings;

/**
 * The single place that turns an entered size into the priced size (FYT-17, FYT-17a): both sides round up to the
 * `pricing.size_step_mm` step (90 x 100 cm is priced as 100 x 100 cm), and an area up to `pricing.flat_price_area_mm2`
 * (1 m²) costs the flat one-square-metre price; above it the price follows the area.
 */
final readonly class BillableSizeResolver
{
    public function __construct(private PricingSettings $settings) {}

    /**
     * The priced area of one example size under a rounding step and a flat-price area that may not be stored yet (CN-02).
     */
    public static function billableArea(int $widthMm, int $heightMm, int $stepMm, int $flatAreaMm2): int
    {
        return max(self::stepped($widthMm, $stepMm) * self::stepped($heightMm, $stepMm), $flatAreaMm2);
    }

    private static function stepped(int $lengthMm, int $stepMm): int
    {
        $step = max(1, $stepMm);

        return intdiv($lengthMm + $step - 1, $step) * $step;
    }

    public function roundUp(int $lengthMm): int
    {
        $step = max(1, $this->settings->size_step_mm);

        return intdiv($lengthMm + $step - 1, $step) * $step;
    }

    /**
     * The area up to which a size costs the flat price (FYT-17).
     */
    public function flatArea(): int
    {
        return $this->settings->flat_price_area_mm2;
    }

    public function resolve(Product $product, int $widthMm, int $heightMm): BillableSize
    {
        $width = $this->roundUp($widthMm);
        $height = $this->roundUp($heightMm);
        $floor = max($this->settings->flat_price_area_mm2, (int) $product->min_billable_area_mm2);

        return new BillableSize($width, $height, max($width * $height, $floor));
    }
}
