<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\DefaultVariant;

/**
 * The parcel of a product as the page states it: a stocked product's own weight and box, a made-to-measure product's package at its
 * default size (the same formula the shipping calculator uses, so the page never differs from the parcel that is really sent).
 */
final readonly class ProductParcel
{
    private const int SQUARE_METRE_MM2 = 1_000_000;

    public function __construct(private DefaultVariant $variants, private ProductFactSources $sources) {}

    /**
     * @return array{weight_g: int, length_mm: int, width_mm: int, height_mm: int, for_size: array{width_mm: int, height_mm: int}|null}|null null while the panel has no packaging data
     */
    public function for(Product $product, ?ProductVariant $selected = null): ?array
    {
        if (! $product->type->requiresDimensions()) {
            $variant = $selected ?? $this->variants->of($product->id);

            return $variant instanceof ProductVariant && $variant->weight_g !== null && $variant->package_length_mm !== null && $variant->package_width_mm !== null && $variant->package_height_mm !== null
                ? ['weight_g' => $variant->weight_g, 'length_mm' => $variant->package_length_mm, 'width_mm' => $variant->package_width_mm, 'height_mm' => $variant->package_height_mm, 'for_size' => null]
                : null;
        }

        $packaging = $this->sources->of($product->id)['packaging'];
        $width = $product->default_width_mm;
        $height = $product->default_height_mm;

        if (! $packaging instanceof \stdClass || $width === null || $height === null) {
            return null;
        }

        $area = max($width * $height, (int) $product->min_billable_area_mm2);

        return [
            'weight_g' => (int) $packaging->base_weight_g + intdiv((int) $packaging->weight_per_m2_g * $area + self::SQUARE_METRE_MM2 - 1, self::SQUARE_METRE_MM2),
            'length_mm' => $width + (int) $product->package_padding_mm,
            'width_mm' => (int) $packaging->section_width_mm,
            'height_mm' => (int) $packaging->section_height_mm,
            'for_size' => ['width_mm' => $width, 'height_mm' => $height],
        ];
    }
}
