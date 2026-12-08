<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Checkout\CartReductions;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Pricing\PriceDisplay;

/**
 * The amounts the cart and the payment page print, from the stored quotes (FYT-02: pages only format them), and whether a line
 * carries a dealer price (B2B-18: the label belongs to the line, not to the buyer's group).
 */
final readonly class CartAmounts
{
    public function __construct(private PriceDisplay $display) {}

    /**
     * The shown unit price of a line in the zone's currency and VAT display.
     */
    public function unit(CartItem $item, ?Product $product, ?Zone $zone): int
    {
        $unit = $item->quoted_unit_price_minor ?? 0;

        return $product instanceof Product ? $this->display->shown($unit, $product, $zone, $item->quoted_entered_unit_minor, false) : $unit;
    }

    public function line(CartItem $item, ?Product $product, ?Zone $zone): int
    {
        return $this->unit($item, $product, $zone) * $item->quantity;
    }

    /**
     * @param  iterable<CartItem>  $items
     * @param  callable(CartItem): ?Product  $productOf
     */
    public function subtotal(iterable $items, callable $productOf, ?Zone $zone): int
    {
        $total = 0;

        foreach ($items as $item) {
            $total += $this->line($item, $productOf($item), $zone);
        }

        return $total;
    }

    /**
     * The VAT of the lines and what they cost with it, after the reductions: the arithmetic of the payment page without
     * shipping, in the zone's currency.
     *
     * @param  iterable<CartItem>  $items
     * @param  callable(CartItem): ?Product  $productOf
     * @return array{vat: int, total: int}
     */
    public function withVat(iterable $items, callable $productOf, ?Zone $zone, CartReductions $reductions): array
    {
        $vat = 0;
        $total = 0;

        foreach ($items as $item) {
            $product = $productOf($item);
            $unit = $item->quoted_unit_price_minor ?? 0;
            $entered = $item->quoted_entered_unit_minor;
            $vat += $product instanceof Product ? $this->display->shownTaxOf($unit, $product, $zone, $entered) * $item->quantity : 0;
            $total += ($product instanceof Product ? $this->display->gross($unit, $product, $zone, $entered) : $unit) * $item->quantity;
        }

        return ['vat' => max(0, $vat - $reductions->vatReductionMinor), 'total' => max(0, $total - $reductions->discountGrossMinor)];
    }

    public function isDealerPriced(CartItem $item): bool
    {
        $quote = $item->quoted_snapshot ?? [];

        return (int) ($quote['group_discount_minor'] ?? 0) > 0 || (bool) ($quote['group_price_listed'] ?? false);
    }
}
