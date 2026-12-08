<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\ValidConfiguration;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Inventory\StockAvailability;

/**
 * Whether the starting configuration of a product (or one variant) can be sold now. The product page, the JSON-LD offer
 * and the Merchant feed all read this one answer so Google never sees a different stock state than the visitor (GMC-01, SD-08).
 */
final readonly class ProductAvailability
{
    public function __construct(private StartingPrice $prices, private StockAvailability $stock) {}

    public function isInStock(Product $product, ?ProductVariant $variant = null): bool
    {
        $configuration = $this->prices->configuration($product, $variant);

        return $configuration instanceof ValidConfiguration && $this->stock->isSellable($configuration);
    }
}
