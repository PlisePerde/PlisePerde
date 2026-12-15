<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Shipping\ShippingOffer;
use App\Enums\PaymentMethod;
use App\Models\Cart;
use App\Services\Cart\FreeShippingProgress;
use App\Services\Checkout\CheckoutTotals;
use App\Services\Localization\MoneyFormatter;
use App\Services\Offers\OfferService;
use App\Services\Orders\ImportCharges;
use App\Services\Payments\AvailablePaymentMethods;
use App\Services\Payments\BankTransferPayments;
use App\Services\Payments\CashOnDeliveryRules;
use App\Services\Pricing\PriceDisplay;
use App\Services\Production\DeliveryDateEstimator;
use App\Services\Production\RequestedDelivery;
use App\Services\Regions\BaseCurrency;
use App\Services\Shipping\ShippingCharge;
use App\Services\Shipping\ShippingQuoter;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;

/**
 * What the page offers for this cart: payment methods, shipping offers with their totals, upsells and delivery dates.
 * The component declares `cart`, `email`, `provinceId`, `districtId`, `shippingQuote`, `requestedDate` and `forgetCart()`.
 */
trait ShowsCheckoutOffer
{
    /**
     * @return array<string, string> payment method value => label
     */
    public function methods(): array
    {
        $cart = $this->cart;
        $labels = [];

        foreach (app(AvailablePaymentMethods::class)->forCart($cart) as $method) {
            $labels[$method->value] = $method->isCard() ? __('store.checkout.card_method') : __('store.checkout.bank_transfer');
        }

        $carrierCode = $this->shippingQuote === '' ? null : collect($this->offers())->firstWhere('publicId', $this->shippingQuote)?->carrierCode;
        $userId = Auth::id();

        if ($cart instanceof Cart && app(CashOnDeliveryRules::class)->allows($cart, $carrierCode, is_int($userId) ? $userId : null, $this->email === '' ? null : $this->email)) {
            $labels[PaymentMethod::CashOnDelivery->value] = __('cash_on_delivery.method');
        }

        return $labels;
    }

    /**
     * The account a bank transfer of this cart goes to, shown before the order is placed (user decision 15.12.2026): the same
     * account the order will name, picked by the cart's currency. Null when the cart has no such account.
     *
     * @return array{bank_name: string, account_holder: string, iban: string}|null
     */
    public function transferAccount(): ?array
    {
        $cart = $this->cart;
        $payments = app(BankTransferPayments::class);

        return $cart instanceof Cart && $payments->hasAccountIn($cart->currency_code) ? $payments->accountFor($cart->currency_code) : null;
    }

    /**
     * Why cash on delivery is missing when only the goods in the cart rule it out (ODM-40); null otherwise.
     */
    public function cashOnDeliveryNotice(): ?string
    {
        $cart = $this->cart;

        return $cart instanceof Cart && app(CashOnDeliveryRules::class)->isHiddenByProducts($cart) ? (string) __('order_page.checkout.cod_products') : null;
    }

    /**
     * Live shipping offers for this cart, cheapest first; stored per cart version so a re-render shows the same prices (KRG-17).
     *
     * @return list<ShippingOffer>
     */
    public function offers(): array
    {
        $cart = $this->cart;

        return $cart instanceof Cart ? app(ShippingQuoter::class)->offers($cart, $this->coupon === '' ? null : $this->coupon) : [];
    }

    /**
     * Upsell / cross-sell offers beside the order summary (KMP-40); the chosen address decides whether an offered service can reach it (KMP-44).
     *
     * @return list<array{id: int, title: string, body: string|null, url: string, discount: string|null}>
     */
    public function upsellOffers(): array
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return [];
        }

        $service = app(OfferService::class);
        $offers = $service->forCheckout($cart, $this->provinceId === '' ? null : (int) $this->provinceId, $this->districtId === '' ? null : (int) $this->districtId, app()->getLocale());
        $service->recordImpressions(array_column($offers, 'id'), session()->driver());

        return $offers;
    }

    /**
     * What a delivery abroad means for customs duties and import taxes, stated before the order (delivery policy, international delivery).
     */
    public function importChargesNotice(): ?string
    {
        $cart = $this->cart;
        $charges = app(ImportCharges::class);

        return $cart instanceof Cart ? $charges->notice($charges->payerFor($cart->zone_id), app()->getLocale()) : null;
    }

    /**
     * The free delivery condition that applies to this cart, as the delivery policy promises to state it at the payment step;
     * null when the shop typed no threshold for the cart currency.
     */
    public function freeShippingCondition(): ?string
    {
        $cart = $this->cart;
        $progress = $cart instanceof Cart ? app(FreeShippingProgress::class)->for($cart) : null;

        if (! $cart instanceof Cart || $progress === null) {
            return null;
        }

        $amount = Money::ofMinor($progress['threshold_minor'], $cart->currency_code, app(BaseCurrency::class)->exponentOf($cart->currency_code));

        return (string) __('shipping_terms.free_from', ['amount' => app(MoneyFormatter::class)->format($amount, app()->getLocale())]);
    }

    /**
     * The free-delivery bar of the delivery step: the cart's discounted total against the threshold of its currency; null without one.
     *
     * @return array{thresholdMinor: int, currentMinor: int, currency: string}|null
     */
    public function freeShippingBar(): ?array
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return null;
        }

        $progress = app(FreeShippingProgress::class)->for($cart, $this->coupon === '' ? null : $this->coupon);

        return $progress === null ? null : ['thresholdMinor' => $progress['threshold_minor'], 'currentMinor' => $progress['current_minor'], 'currency' => $cart->currency_code];
    }

    public function shippingIsSetUp(): bool
    {
        $cart = $this->cart;

        return $cart instanceof Cart && app(ShippingQuoter::class)->isConfigured($cart);
    }

    /**
     * What the customer pays for the chosen offer, formatted; null when none is chosen.
     *
     * @return array{shipping: string, services: string|null, vat: string|null, vatIncluded: bool, total: string}|null
     */
    public function totals(): ?array
    {
        $cart = $this->cart;

        $offer = collect($this->offers())->firstWhere('publicId', $this->shippingQuote);

        if (! $cart instanceof Cart || ! $offer instanceof ShippingOffer) {
            return null;
        }

        return app(CheckoutTotals::class)->for($cart, $offer, $this->cartItems, $this->lineProducts, $this->reductions());
    }

    /**
     * Pricing the cart again gives it a new version, and shipping offers are stored per version: the customer keeps the carrier they
     * chose, now as the offer of the new version, so the second confirmation does not fail on a stale offer id.
     */
    private function keepShippingChoice(): void
    {
        $previous = $this->shippingQuote === '' ? null : app(ShippingQuoter::class)->carrierCodeOf($this->shippingQuote);
        $this->forgetCart();
        $offers = $this->offers();
        $same = collect($offers)->first(static fn (ShippingOffer $offer): bool => $offer->carrierCode === $previous);

        $this->shippingQuote = $same instanceof ShippingOffer ? $same->publicId : ($offers[0]->publicId ?? '');
    }

    /**
     * The estimated delivery range of everything that has to be produced, from the one shared estimator (MSF-26), for the
     * carrier the buyer chose (URT-29).
     */
    public function delivery(): ?string
    {
        $range = $this->estimatedRange();

        return $range === null ? null : app(DeliveryDateEstimator::class)->label($range, app()->getLocale());
    }

    /**
     * The offer row's price: "free" or the carrier amount formatted like every other storefront price.
     */
    public function offerPrice(ShippingOffer $offer): string
    {
        if ($offer->free) {
            return (string) __('store.checkout.free_shipping');
        }

        $cart = $this->cart;
        $display = app(PriceDisplay::class);
        // Where prices are listed without VAT the row shows the carrier's price without it too, the same figure the summary adds up.
        $amount = $cart instanceof Cart && ! $display->includesTax($display->zone($cart)) ? app(ShippingCharge::class)->forCart($cart, $offer->amountMinor)['ex_tax'] : $offer->amountMinor;

        return app(MoneyFormatter::class)->format(Money::ofMinor($amount, $offer->currencyCode, 2), app()->getLocale());
    }

    /**
     * What an offer row says about the time it takes (KRG-19): the delivery dates with that carrier, or its transit days when
     * no date can be promised.
     */
    public function offerArrival(ShippingOffer $offer): string
    {
        $cart = $this->cart;
        $estimator = app(DeliveryDateEstimator::class);
        $transit = ['min' => $offer->transitMinDays, 'max' => $offer->transitMaxDays];
        $range = $cart instanceof Cart ? ($estimator->rangeForCart($cart, $transit) ?? $estimator->rangeForStockCart($cart, $transit)) : null;

        return $range === null ? (string) __('store.checkout.transit', ['min' => $offer->transitMinDays, 'max' => $offer->transitMaxDays]) : $estimator->label($range, app()->getLocale());
    }

    /**
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}|null
     */
    private function estimatedRange(): ?array
    {
        $cart = $this->cart;
        $offer = $this->shippingQuote === '' ? null : collect($this->offers())->firstWhere('publicId', $this->shippingQuote);

        return $cart instanceof Cart ? app(DeliveryDateEstimator::class)->rangeForCart($cart, $offer instanceof ShippingOffer ? ['min' => $offer->transitMinDays, 'max' => $offer->transitMaxDays] : null) : null;
    }

    /**
     * Whether the choice of a delivery day is offered: the option is on and an estimate exists to compare it with (URT-30, URT-31).
     */
    public function offersRequestedDate(): bool
    {
        return app(RequestedDelivery::class)->enabled() && $this->estimatedRange() !== null;
    }

    private function requestedDateAllowed(): bool
    {
        $range = $this->estimatedRange();

        return ! app(RequestedDelivery::class)->enabled() || app(RequestedDelivery::class)->accept($this->requestedDate, $range['earliest'] ?? null) !== null;
    }
}
