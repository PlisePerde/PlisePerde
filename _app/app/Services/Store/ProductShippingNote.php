<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Pricing\PriceBreakdown;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Zone;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Shipping\ProductShipping;

/**
 * The shipping fee of one unit in the starting size as the delivery tab prints it: the same figure the JSON-LD offer and
 * the Merchant feed state (ADR-0753). Null while the shop's set-up does not say it.
 */
final readonly class ProductShippingNote
{
    public function __construct(
        private StartingPrice $prices,
        private ShownPriceResolver $shownPrices,
        private PriceDisplay $display,
        private ProductShipping $shipping,
        private ProductPageExtras $extras,
        private MoneyFormatter $money,
    ) {}

    public function for(Product $product, ?ProductVariant $variant, string $locale): ?string
    {
        $zone = $this->display->zone();
        $breakdown = $zone instanceof Zone ? $this->prices->forVariant($product, $variant) : null;

        if (! $zone instanceof Zone || ! $breakdown instanceof PriceBreakdown) {
            return null;
        }

        $fee = $this->shipping->unitFee($product, $this->shownPrices->forBreakdown($product, $breakdown, $zone)->netMinor, $zone, $variant);

        if ($fee === null) {
            return null;
        }

        $size = $this->extras->defaultSize($product);
        $amount = $this->money->format($this->display->money($fee, $zone), $locale);

        if ($size === null) {
            return (string) __($fee === 0 ? 'colours.product.shipping_free_unit' : 'colours.product.shipping_fee_unit', ['amount' => $amount]);
        }

        return (string) __($fee === 0 ? 'colours.product.shipping_free' : 'colours.product.shipping_fee', ['size' => $size, 'amount' => $amount]);
    }
}
