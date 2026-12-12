<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;

/**
 * The production time of a product in business days as one range: the longest time is `production_lead_days`, the shortest is optional.
 * Every place that states it (page, specification row, structured data, mirror, feed, quick view) reads it here, so they agree.
 */
final class ProductLeadTime
{
    /**
     * @return array{min: int, max: int}|null null while the product states no production time
     */
    public function of(Product $product): ?array
    {
        $max = $product->production_lead_days;

        if ($max === null || $max < 1) {
            return null;
        }

        $min = $product->production_lead_days_min;

        return ['min' => $min === null || $min < 1 || $min > $max ? $max : $min, 'max' => $max];
    }

    /**
     * "4" for one time, "2–4" for a range: the text that fills the `:days` or `:count` of a translated sentence.
     */
    public function text(Product $product): ?string
    {
        $range = $this->of($product);

        return $range === null ? null : ($range['min'] === $range['max'] ? (string) $range['max'] : $range['min'].'–'.$range['max']);
    }
}
