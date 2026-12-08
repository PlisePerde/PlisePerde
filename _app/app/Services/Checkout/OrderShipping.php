<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\CheckoutData;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Regions\PriceQuote;
use App\Data\Regions\TaxLine;
use App\Data\Shipping\ShippingOffer;
use App\Enums\OrderSource;
use App\Exceptions\Checkout\CartNotReadyException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Cart\FreeShippingProgress;
use App\Services\Shipping\ShippingCharge;
use App\Services\Shipping\ShippingQuoter;
use App\Settings\ShippingSettings;

/**
 * The shipping part of placing an order: which stored offer the order takes and what it costs without tax (KRG-17, KRG-18, KRG-23).
 */
final readonly class OrderShipping
{
    public function __construct(private ShippingQuoter $shipping, private ShippingCharge $shippingCharge, private ShippingSettings $shippingSettings, private FreeShippingProgress $freeShipping) {}

    /**
     * The server-side shipping charge (KRG-17, KRG-18, KRG-23): the chosen offer must be the stored, unexpired quote of this
     * cart version; a client-sent amount never exists. When no carrier is set up for the zone the order carries no shipping.
     *
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines
     * @return array{offer: ShippingOffer|null, ex_tax: int, tax: int, rate: array{code: string, numerator: int, denominator: int}|null}
     */
    public function resolve(Cart $cart, CheckoutData $data, array $lines): array
    {
        $none = ['offer' => null, 'ex_tax' => 0, 'tax' => 0, 'rate' => null];

        // The replacement of an exchange travels at the seller's cost; the customer is never charged shipping for it.
        if ($data->source === OrderSource::Exchange->value) {
            return $none;
        }

        if ($data->shippingQuoteId === null) {
            if ($this->shipping->isConfigured($cart)) {
                throw CartNotReadyException::shippingRequired();
            }

            return $none;
        }

        $offer = $this->shipping->valid($cart, $data->shippingQuoteId);

        // A free offer holds only while the total after the order's own discounts still reaches the threshold (KRG-10).
        if (! $offer instanceof ShippingOffer || ($offer->free && $offer->source !== 'fixed' && ! ($this->freeShipping->for($cart, $data->couponCode)['reached'] ?? false))) {
            throw CartNotReadyException::shippingOfferExpired();
        }

        $rate = $this->shippingCharge->highestRate(array_map(static fn (array $line): TaxLine => $line['quote']->tax, $lines));

        $split = $this->shippingCharge->split($offer->amountMinor, $this->shippingSettings->rates_include_tax, $rate['numerator'] ?? 0, $rate['denominator'] ?? 1);

        return ['offer' => $offer, 'ex_tax' => $split['ex_tax'], 'tax' => $split['tax'], 'rate' => $rate];
    }
}
