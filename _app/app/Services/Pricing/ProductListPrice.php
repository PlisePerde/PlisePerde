<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\ShownPrice;
use App\Models\Product;
use App\Services\Localization\MoneyFormatter;

/**
 * The starting price of a product as the admin list prints it (AI-03): the same shown price the page, the feed and the mirror use,
 * formatted in the panel locale; null when the product cannot be priced yet.
 */
final readonly class ProductListPrice
{
    public function __construct(private ShownPriceResolver $shownPrices, private PriceDisplay $display, private MoneyFormatter $money) {}

    public function for(Product $product, string $locale): ?string
    {
        $shown = $this->shownPrices->forProduct($product);

        if (! $shown instanceof ShownPrice) {
            return null;
        }

        $zone = $this->display->zone();

        return $this->money->format($this->display->money($shown->priceMinor, $zone), $locale);
    }
}
