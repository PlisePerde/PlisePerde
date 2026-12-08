<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Data\Catalog\PublicationFailure;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Catalog\Publication\ProductPublicationCheck;

/**
 * What still stands between a saved product and publication, one line per missing condition
 * (docs/06-panels/blueprints/admin-catalog.md, AI-05).
 */
final readonly class ProductReadiness
{
    public function __construct(private ProductPublicationCheck $check, private ProductPublicationRule $rules) {}

    /**
     * @return list<string> empty when the saved product may be published
     */
    public function of(Product $product): array
    {
        $check = $this->check;
        $rules = $this->rules;
        $reasons = array_map(static fn (PublicationFailure $failure): string => $failure->message(), $check->failures($check->stored($product)));

        if ($rules->lacksPriceTable(PublicationStatus::Published, $product->pricing_strategy, $product)) {
            $reasons[] = (string) __('product_form.matrix_required');
        } elseif ($rules->leavesSizesUnpriced(PublicationStatus::Published, $product->pricing_strategy, $product, $product->getAttribute('max_width_mm'), $product->getAttribute('max_height_mm'))) {
            $reasons[] = (string) __('price_table_import.problems.does_not_cover');
        }

        $gap = $rules->productionGap(PublicationStatus::Published, $product->type, (bool) $product->getAttribute('has_stock_tracking'), $product);

        if ($gap !== null) {
            $reasons[] = (string) __('product_form.'.$gap);
        }

        return $reasons;
    }
}
