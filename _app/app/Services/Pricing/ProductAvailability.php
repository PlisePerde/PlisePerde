<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\ValidConfiguration;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cache\RequestMemo;
use App\Services\Inventory\StockAvailability;
use App\Settings\AppearanceSettings;

/**
 * Whether the starting configuration of a product (or one variant) can be sold now. The product page, the JSON-LD offer
 * and the Merchant feed all read this one answer so Google never sees a different stock state than the visitor (GMC-01, SD-08).
 */
final readonly class ProductAvailability
{
    public function __construct(private StartingPrice $prices, private StockAvailability $stock, private RequestMemo $memo) {}

    /**
     * How many pieces of the starting configuration can still be made; null when no stock limits it.
     */
    public function sellableTimes(Product $product, ?ProductVariant $variant = null): ?int
    {
        return $this->memo->remember('sellable-times:'.$product->id.':'.($variant->id ?? 0), function () use ($product, $variant): ?int {
            $configuration = $this->prices->configuration($product, $variant);

            return $configuration instanceof ValidConfiguration ? $this->stock->sellableTimes($configuration) : null;
        });
    }

    /**
     * In stock, but no more than the shop's "low stock" threshold can still be made. The page, the schema and the mirror all ask this.
     */
    public function isLowStock(Product $product, ?ProductVariant $variant = null): bool
    {
        $threshold = app(AppearanceSettings::class)->low_stock_threshold;

        if ($threshold <= 0 || ! $this->isInStock($product, $variant)) {
            return false;
        }

        $times = $this->sellableTimes($product, $variant);

        return $times !== null && $times <= $threshold;
    }

    public function isInStock(Product $product, ?ProductVariant $variant = null): bool
    {
        // The offer in the page data and the facts under the pictures ask the same question in one request.
        return $this->memo->remember('in-stock:'.$product->id.':'.($variant->id ?? 0), function () use ($product, $variant): bool {
            $configuration = $this->prices->configuration($product, $variant);

            return $configuration instanceof ValidConfiguration && $this->stock->isSellable($configuration);
        });
    }
}
