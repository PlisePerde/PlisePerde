<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Regions\TaxLine;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Zone;
use App\Services\Cart\CartPricer;
use App\Services\Regions\TaxCalculator;
use App\Services\Regions\ZoneCurrency;
use App\Settings\ShippingSettings;

/**
 * Splits a shipping price into the amount without tax and the tax (KRG-23). The rate is the highest rate in the cart;
 * whether the stored price includes tax is the setting `shipping.rates_include_tax`. A VAT-included price is split like a
 * VAT-included product price (spec 062); otherwise the VAT is rounded half-up on top.
 */
final readonly class ShippingCharge
{
    public function __construct(private CartPricer $pricer, private ShippingSettings $settings, private TaxCalculator $taxes, private ZoneCurrency $currency) {}

    /**
     * The highest tax rate among the given line taxes; null when there are none.
     *
     * @param  iterable<TaxLine>  $taxes
     * @return array{code: string, numerator: int, denominator: int}|null
     */
    public function highestRate(iterable $taxes): ?array
    {
        $rate = null;

        foreach ($taxes as $tax) {
            if ($rate === null || $tax->rateNumerator * $rate['denominator'] > $rate['numerator'] * $tax->rateDenominator) {
                $rate = ['code' => $tax->taxCode, 'numerator' => $tax->rateNumerator, 'denominator' => $tax->rateDenominator];
            }
        }

        return $rate;
    }

    /**
     * What the customer pays for an offer, split as the order will store it; the cart is priced the same way checkout prices it.
     *
     * @return array{ex_tax: int, tax: int, gross: int}
     */
    public function forCart(Cart $cart, int $amountMinor): array
    {
        $zone = Zone::query()->findOrFail($cart->zone_id);
        $rate = $this->currency->rateOf($zone);
        $taxes = [];

        foreach (CartItem::query()->where('cart_id', $cart->id)->get() as $item) {
            $taxes[] = $this->pricer->price($item, $zone, $rate)['quote']->tax;
        }

        $highest = $this->highestRate($taxes);
        $split = $this->split($amountMinor, $this->settings->rates_include_tax, $highest['numerator'] ?? 0, $highest['denominator'] ?? 1);

        return $split + ['gross' => $split['ex_tax'] + $split['tax']];
    }

    /**
     * @return array{ex_tax: int, tax: int}
     */
    public function split(int $amountMinor, bool $includesTax, int $rateNumerator, int $rateDenominator): array
    {
        if ($amountMinor <= 0 || $rateNumerator <= 0) {
            return ['ex_tax' => max(0, $amountMinor), 'tax' => 0];
        }

        // A price that holds the VAT is split by the one method of spec 062: net is rounded, VAT is what is left.
        if ($includesTax) {
            $split = $this->taxes->splitGross($amountMinor, new TaxLine('vat', $rateNumerator, $rateDenominator, 0));

            return ['ex_tax' => $split['net'], 'tax' => $split['tax']];
        }

        return ['ex_tax' => $amountMinor, 'tax' => intdiv($amountMinor * $rateNumerator * 2 + $rateDenominator, 2 * $rateDenominator)];
    }
}
