<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\PriceBreakdown;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\CountryZones;
use App\Services\Regions\NewestFxRate;
use App\Services\Regions\TaxCalculator;
use LogicException;

/**
 * Writes onto a cart line what it was priced with and what the buyer was shown with it (SPT-05, FYT-10, FYT-45): the unit net price,
 * the typed unit price with VAT (spec 062), the product's price version, the price document (also with the VAT rate of the cart's zone
 * at that moment), the exchange rate record of a foreign-currency cart and the pricing policy version. The order compares its own
 * calculation with these before it takes the customer's money (SPT-36). Nothing here calls an outside source.
 */
final readonly class CartLineQuote
{
    public function __construct(private BaseCurrency $baseCurrency, private NewestFxRate $rates, private TaxCalculator $taxes, private CountryZones $zones) {}

    public function apply(CartItem $item, PriceBreakdown $breakdown, Cart $cart, Product $product): void
    {
        $currency = (string) $cart->currency_code;
        $item->quoted_unit_price_minor = $breakdown->unitNetMinor;
        $item->quoted_entered_unit_minor = $breakdown->enteredUnitMinor;
        $item->quoted_price_version = $breakdown->priceVersion;
        $item->price_breakdown_snapshot = $breakdown->toArray();
        $item->quoted_snapshot = $breakdown->toArray() + ['tax_rate' => $this->rateOf($this->zones->byId((int) $cart->zone_id), $product)];
        $item->pricing_policy_version = $breakdown->policyVersion;
        $item->fx_rate_id = $currency === $this->baseCurrency->code() ? null : $this->rates->for($currency)?->id;
    }

    /**
     * The VAT rate the line's zone charges now, as [numerator, denominator]; null while the zone's VAT is undecided.
     *
     * @return array{0: int, 1: int}|null
     */
    public function rateOf(?Zone $zone, ?Product $product): ?array
    {
        if (! $zone instanceof Zone || ! $product instanceof Product) {
            return null;
        }

        try {
            $line = $this->taxes->forNet(0, $product, $zone, now()->startOfMinute());
        } catch (LogicException) {
            return null;
        }

        return [$line->rateNumerator, $line->rateDenominator];
    }
}
