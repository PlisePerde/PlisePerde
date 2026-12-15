<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\CartReductions;
use App\Data\Shipping\ShippingOffer;
use App\Enums\ProductType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceDisplay;
use App\Services\Shipping\ShippingCharge;
use Illuminate\Support\Collection;

/**
 * What the customer pays at checkout for the chosen shipping offer, formatted for the page (BLG-17): items with VAT plus shipping with VAT.
 */
final readonly class CheckoutTotals
{
    public function __construct(
        private MoneyFormatter $formatter,
        private ShippingCharge $shippingCharge,
        private PriceDisplay $display,
    ) {}

    /**
     * @param  Collection<int, CartItem>  $items
     * @param  Collection<int, Product>  $products  keyed by product id
     * @return array{shipping: string, services: string|null, vat: string|null, vatIncluded: bool, total: string}
     */
    public function for(Cart $cart, ShippingOffer $offer, Collection $items, Collection $products, ?CartReductions $reductions = null): array
    {
        $reductions ??= CartReductions::none();
        ['gross' => $shipping, 'tax' => $shippingTax] = $reductions->freeShipping ? ['gross' => 0, 'tax' => 0] : $this->shippingCharge->forCart($cart, $offer->amountMinor);
        $zone = $this->display->zone($cart);
        $itemsGross = 0;
        $vat = 0;
        $services = 0;

        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            $unitNet = $item->quoted_unit_price_minor ?? 0;
            // Unit net and unit VAT in the zone's currency, times the quantity: the way the order line is stored (BLG-17).
            $entered = $item->quoted_entered_unit_minor;
            $vat += $product instanceof Product ? $this->display->shownTaxOf($unitNet, $product, $zone, $entered) * $item->quantity : 0;
            $gross = ($product instanceof Product ? $this->display->gross($unitNet, $product, $zone, $entered) : $unitNet) * $item->quantity;
            $itemsGross += $gross;
            $services += $product instanceof Product && $product->type === ProductType::Service ? $gross : 0;
        }

        // The total is what the order will ask for: campaigns taken off. The VAT includes the one of the shipping (MSF-23).
        $vat += $shippingTax - $reductions->vatReductionMinor;
        $itemsGross -= $reductions->discountGrossMinor;
        $total = $itemsGross + $shipping;

        $locale = app()->getLocale();
        $money = fn (int $minor): string => $this->formatter->format($this->display->money($minor, $zone), $locale);

        // The VAT row shows only when prices are listed without it; then the shipping row is net too, so the rows above the total
        // add up to it (subtotal + shipping + VAT = total) instead of counting the shipping's VAT twice.
        $includesTax = $this->display->includesTax($zone);

        return [
            'shipping' => $money($includesTax ? $shipping : $shipping - $shippingTax),
            'services' => $services > 0 ? $money($services) : null,
            'vat' => $vat > 0 ? $money($vat) : null,
            'vatIncluded' => $includesTax,
            'total' => $money($total),
        ];
    }
}
