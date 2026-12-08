<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Models\Product;
use App\Services\Cache\FailSoftCache;
use App\Services\Pricing\ProductAvailability;

/**
 * The "tell me when it is back" link of a product card (OTM-26, OTM-29): only for a sold-out product, and only while both
 * the card itself and the list it stands in are open. The category list has its own snapshot of the stock.
 */
final readonly class BackInStockCardLink
{
    public function __construct(private BackInStockVisibility $visibility, private ProductAvailability $availability) {}

    public function isOpenIn(string $list): bool
    {
        return $this->visibility->isVisible('product_card') && $this->visibility->isVisible($list);
    }

    public function for(Product $product, string $url, string $list): ?string
    {
        if (! $this->isOpenIn($list)) {
            return null;
        }

        // The stock answer walks price, configuration and stock tables, so a list of cards keeps it for a short time.
        $inStock = app(FailSoftCache::class)->remember('card:in-stock:'.$product->id, config()->integer('search.stock_cache_seconds'), fn (): bool => $this->availability->isInStock($product));

        return $inStock ? null : $url.'#notify';
    }
}
