<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ReferenceAmount;
use App\Data\Pricing\ShownPrice;
use App\Data\Promotions\SalePrice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Zone;
use App\Services\Promotions\ProductSalePrice;

/**
 * Turns a net starting price into the price the visitor sees: the unconditional product discount applied, VAT shown the way the
 * zone says (KMP-46…KMP-52, BLG-29). It is the single source for the product page, the cards, the JSON-LD and the Merchant feed, so
 * the page, the structured data and the feed cannot disagree.
 */
final readonly class ShownPriceResolver
{
    public function __construct(private StartingPrice $prices, private PriceDisplay $display, private ProductSalePrice $sales) {}

    /**
     * The starting price of a product (or of one variant); null when the product cannot be priced yet.
     */
    public function forProduct(Product $product, ?ProductVariant $variant = null, ?Zone $zone = null): ?ShownPrice
    {
        $breakdown = $this->prices->forVariant($product, $variant);

        return $breakdown instanceof PriceBreakdown ? $this->forBreakdown($product, $breakdown, $zone ?? $this->display->zone()) : null;
    }

    public function forBreakdown(Product $product, PriceBreakdown $breakdown, ?Zone $zone): ShownPrice
    {
        return $this->forNet($product, $breakdown->unitNetMinor, $zone, $breakdown->enteredUnitMinor);
    }

    public function forNet(Product $product, int $unitNetMinor, ?Zone $zone, ?int $enteredMinor = null): ShownPrice
    {
        $sale = $this->sales->for($product, $unitNetMinor, $enteredMinor);

        if (! $sale instanceof SalePrice) {
            return new ShownPrice($this->display->shown($unitNetMinor, $product, $zone, $enteredMinor), $unitNetMinor, enteredMinor: $enteredMinor);
        }

        $before = $sale->strikethrough;

        return new ShownPrice(
            $this->display->shown($sale->saleNetMinor, $product, $zone, $sale->saleEnteredMinor),
            $sale->saleNetMinor,
            $before instanceof ReferenceAmount ? $this->display->shown($before->netMinor, $product, $zone, $before->enteredMinor) : null,
            $sale->endsAt,
            true,
            $sale->saleEnteredMinor,
            $sale->startsAt,
        );
    }
}
