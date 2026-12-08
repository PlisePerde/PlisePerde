<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\CheckoutData;
use App\Data\Checkout\OrderDraft;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Promotions\CouponDiscount;
use App\Data\Regions\PriceQuote;
use App\Data\Shipping\ShippingOffer;
use App\Exceptions\Checkout\CartNotReadyException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Regions\FxRateUnavailableException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\Zone;
use App\Services\Cart\CartLineQuote;
use App\Services\Cart\CartLineSellability;
use App\Services\Cart\CartPricer;
use App\Services\Production\DeliveryDateEstimator;
use App\Services\Production\RequestedDelivery;
use App\Services\Promotions\PromotionCustomerKey;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\CurrentFxRate;
use App\Services\Regions\DeliveryZones;
use App\Services\Segments\BuyerKeys;
use App\Services\Services\ServiceArea;
use App\Services\Services\ServiceLines;
use App\Settings\RegionSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Prices a cart with the buyer's choices into an order draft, without writing an order. The client sends choices, never amounts (MSF-06).
 */
final readonly class OrderDraftBuilder
{
    public function __construct(
        private BaseCurrency $baseCurrency,
        private CartPricer $pricer,
        private OrderPromotions $promotions,
        private OrderShipping $shipping,
        private DeliveryDateEstimator $delivery,
        private RequestedDelivery $requestedDelivery,
        private ServiceLines $serviceLines,
        private ServiceArea $serviceArea,
        private CurrentFxRate $rates,
        private CartLineSellability $sellability,
        private CartLineQuote $lineQuotes,
        private BuyerKeys $buyerKeys,
        private RegionSettings $regions,
        private DeliveryZones $deliveryZones,
    ) {}

    /**
     * @param  Collection<int, CartItem>  $items
     *
     * @throws CartNotReadyException
     */
    public function build(Cart $cart, Collection $items, CheckoutData $data): OrderDraft
    {
        // BLG-11: no order goes to a country the buyer is not served in, whatever the browser sent.
        $served = $this->deliveryZones->forBuyer($data->shipping->countryCode, $cart->user_id);

        if (! $served instanceof Zone) {
            throw CartNotReadyException::countryNotServed();
        }

        $zone = Zone::query()->findOrFail($cart->zone_id);

        // A switched-off region sells only by its own rules (BLG-11b): the cart must be priced in it.
        if (! $served->is_active && $served->id !== $zone->id) {
            throw CartNotReadyException::totalsChanged();
        }
        $rate = $zone->currency_code === $this->baseCurrency->code() ? null : $this->rateFor($zone->currency_code);

        // BLG-19: a rate newer than the one the cart was priced with changes what the buyer pays, so it is confirmed again.
        if ($rate instanceof FxRate && $cart->fx_rate_id !== null && $cart->fx_rate_id !== $rate->id) {
            throw CartNotReadyException::totalsChanged();
        }

        [$provinceId, $districtId] = $this->serviceArea->idsOf($data->shipping->provinceName, $data->shipping->districtName);

        if (! $this->serviceLines->coveredAt($cart, $provinceId, $districtId)) {
            throw CartNotReadyException::serviceOutsideArea();
        }

        $lines = $this->pricedLines($items, $zone, $rate);
        $subtotal = array_sum(array_column($lines, 'net'));
        $customerKey = PromotionCustomerKey::of($cart->user_id, $data->email, $data->phone);
        ['offer' => $offer, 'ex_tax' => $shippingGross, 'tax' => $shippingTax, 'rate' => $shippingRate] = $this->shipping->resolve($cart, $data, $lines);
        $discounted = $this->promotions->apply($cart, $data, $zone, $lines, $customerKey, $shippingGross, $rate, $offer?->carrierCode);
        $shippingDiscount = array_any($discounted->applied, static fn (CouponDiscount $promotion): bool => $promotion->freeShipping) ? $shippingGross : 0;
        $shippingTax = $shippingDiscount > 0 ? 0 : $shippingTax;

        // The date stored on the order is the one of the carrier the buyer chose (URT-29).
        $promised = $this->delivery->rangeForCart($cart, $offer instanceof ShippingOffer ? ['min' => $offer->transitMinDays, 'max' => $offer->transitMaxDays] : null);
        $requested = $this->requestedDelivery->accept($data->requestedDeliveryDate, $promised['earliest'] ?? null);
        $promised = $promised === null ? null : ($requested instanceof CarbonImmutable && $requested->greaterThan($promised['latest']) ? $requested : $promised['latest']);

        return new OrderDraft(
            zone: $zone,
            rate: $rate,
            currencyExponent: (int) DB::table('currencies')->where('code', $zone->currency_code)->value('exponent'),
            lines: $discounted->lines,
            subtotalMinor: $subtotal,
            discountMinor: $discounted->discountMinor(),
            offer: $offer,
            shippingGrossMinor: $shippingGross,
            shippingDiscountMinor: $shippingDiscount,
            shippingTaxMinor: $shippingTax,
            shippingRate: $shippingRate,
            applied: $discounted->applied,
            customerKey: $customerKey,
            promisedDate: $promised,
            requestedDate: $requested,
            taxMinor: $discounted->taxMinor() + $shippingTax,
            provinceId: $provinceId,
            districtId: $districtId,
            discountRecords: $discounted->records,
            buyerKeys: array_values($this->buyerKeys->for($data->email, $data->phone)),
            fxMarginBasisPoints: $this->regions->fx_margin_basis_points,
        );
    }

    /**
     * Every line priced again by the server (MSF-06) and checked against what the buyer was shown.
     *
     * @param  Collection<int, CartItem>  $items
     * @return array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}> keyed by line number
     *
     * @throws CartNotReadyException
     */
    private function pricedLines(Collection $items, Zone $zone, ?FxRate $rate): array
    {
        $lines = [];
        $changes = [];
        $taxMoved = false;

        foreach ($items->values() as $number => $item) {
            try {
                $line = $this->pricer->price($item, $zone, $rate);
            } catch (InvalidConfigurationException) {
                throw CartNotReadyException::invalidLine();
            }

            if (! $this->sellability->isSoldIn($line['config']->product, $zone)) {
                throw CartNotReadyException::notSoldInZone();
            }

            if ($this->priceMoved($item, $line['breakdown'])) {
                $changes[] = ['item_id' => $item->id, 'product_id' => $item->product_id, 'old_net_minor' => (int) $item->quoted_unit_price_minor, 'new_net_minor' => $line['breakdown']->unitNetMinor, 'quantity' => $item->quantity]
                    // The typed amounts exist only for a VAT-included catalogue (spec 062).
                    + array_filter(['old_entered_minor' => $item->quoted_entered_unit_minor, 'new_entered_minor' => $line['breakdown']->enteredUnitMinor], static fn (?int $typed): bool => $typed !== null);
            }

            $taxMoved = $taxMoved || $this->taxRateMoved($item, $zone, $line['config']);
            $lines[$number + 1] = $line;
        }

        // Every moved price is reported together, so the customer sees each old and new amount and confirms the new total (SPT-36).
        if ($changes !== []) {
            throw CartNotReadyException::pricesChanged($changes);
        }

        if ($taxMoved) {
            throw CartNotReadyException::totalsChanged();
        }

        return $lines;
    }

    private function priceMoved(CartItem $item, PriceBreakdown $breakdown): bool
    {
        return $item->quoted_unit_price_minor !== null
            && ((int) $item->quoted_unit_price_minor !== $breakdown->unitNetMinor || $item->quoted_entered_unit_minor !== $breakdown->enteredUnitMinor);
    }

    /**
     * A VAT rate that changed since the line was shown changes the total although the net price did not.
     */
    private function taxRateMoved(CartItem $item, Zone $zone, ValidConfiguration $config): bool
    {
        $shown = $item->quoted_snapshot['tax_rate'] ?? null;
        $now = $this->lineQuotes->rateOf($zone, $config->product);

        return is_array($shown) && $now !== null && (int) $shown[0] * $now[1] !== $now[0] * (int) $shown[1];
    }

    /**
     * The current rate; fetched on the spot when it is missing or from an earlier day, and only when the source cannot answer is the
     * customer told the shop cannot take this order now (BLG-14, BLG-15).
     */
    private function rateFor(string $currency): FxRate
    {
        try {
            return $this->rates->for($currency);
        } catch (FxRateUnavailableException) {
            throw CartNotReadyException::currencyUnavailable();
        }
    }
}
