<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Actions\Checkout\PlaceOrder;
use App\Data\Checkout\CheckoutData;
use App\Enums\OrderStatus;
use App\Exceptions\Cart\CartVersionConflictException;
use App\Exceptions\Checkout\CartNotReadyException;
use App\Exceptions\Checkout\CheckoutConflictException;
use App\Exceptions\Checkout\LegalAcceptanceRequiredException;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Legal\LegalFillException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Production\RecipeException;
use App\Exceptions\Promotions\CouponException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\CheckoutLineProblems;
use App\Services\Checkout\PriceChangeDescriber;
use App\Services\Legal\LegalFailureAlert;
use App\Services\Orders\OrderLinks;
use App\Services\Promotions\CouponAttempts;
use App\Services\Regions\NewestFxRate;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Places the order for the checkout page and turns every refusal of the order action into the notice the buyer sees. The component
 * declares the form state these notices write to and uses ManagesCartLines, ShowsCheckoutOffer and the coupon concerns.
 */
trait PlacesCheckoutOrder
{
    /**
     * @return Order|null null when the order was refused (the notice is set) or the buyer was sent to the order already placed
     */
    private function placeOrderOrRefuse(Cart $cart, CheckoutData $data): ?Order
    {
        try {
            return app(PlaceOrder::class)->handle($cart, $data);
        } catch (CartNotReadyException $exception) {
            if ($exception->orderId !== null) {
                $this->redirectToOrder(Order::findOrFail($exception->orderId));

                return null;
            }

            $this->reportNotReady($exception, $cart);

            return null;
        } catch (CheckoutConflictException) {
            // SCO-04: the key was used with other content; a new confirmation gets a new key.
            $this->requestKey = (string) Str::ulid();
            $this->formError = (string) __('checkout_flow.conflict');

            return null;
        } catch (CartVersionConflictException) {
            $this->forgetCart();
            $this->openCart();
            $this->formError = (string) __('checkout_flow.cart_changed');

            return null;
        } catch (CouponException $exception) {
            $this->refuseCoupon($exception, $cart);

            return null;
        } catch (LegalAcceptanceRequiredException $exception) {
            if ($exception->reason === 'text_changed') {
                $this->acceptedLegal = [];
                $this->formError = $exception->userMessage();
            } else {
                $this->formError = (string) __('store.legal.required');
            }

            return null;
        } catch (LegalFillException $exception) {
            app(LegalFailureAlert::class)->contractNotFilled($exception->getMessage());
            $this->formError = (string) __('store.checkout.commercial_info');

            return null;
        } catch (InsufficientStockException $exception) {
            $this->shortLineHash = $exception->lineHash;
            $this->formError = (string) __('store.checkout.out_of_stock');
            $this->lineProblems = app(CheckoutLineProblems::class)->for($cart, app()->getLocale());

            return null;
        } catch (InvalidConfigurationException|RecipeException $exception) {
            // A configuration the recipe cannot produce is logged for staff (URT-13).
            if ($exception instanceof RecipeException) {
                report($exception);
            }

            $this->formError = __('store.checkout.unavailable');

            return null;
        }
    }

    /**
     * A coupon that stops holding at the moment of confirmation (limit reached, campaign over) is dropped and the new total is asked
     * for again; a code that was never valid stays in the field to be corrected.
     */
    private function refuseCoupon(CouponException $exception, Cart $cart): void
    {
        $this->countRefusedCoupon($cart, $exception);
        $this->couponNotice = null;
        // Someone else took the last use while this order was placed: the total shown is gone, so it is confirmed again (KMP-25).
        // Any other refusal of a code reads the same whatever its reason, so a guess learns nothing (KMP-38).
        $this->formError = $exception->lostAtRedemption ? (string) __('checkout_pricing.totals_changed') : $this->couponMessage($exception);

        if (in_array($exception->reason, CouponException::LOST_AT_CONFIRMATION, true)) {
            $this->coupon = '';
            $this->acceptedLegal = [];
            $this->formError .= ' '.__('checkout_flow.coupon_dropped');
        }
    }

    private function reportNotReady(CartNotReadyException $exception, Cart $cart): void
    {
        // A line the new region does not sell is named with its reason, like a line that no longer holds (BLG-10).
        if (in_array($exception->reason, ['invalid_line', CartNotReadyException::NOT_SOLD_IN_ZONE], true)) {
            $this->lineProblems = app(CheckoutLineProblems::class)->for($cart, app()->getLocale());
        }

        if ($exception->asksForNewConfirmation()) {
            $this->priceChanges = app(PriceChangeDescriber::class)->describe($exception->changes, $cart);
            $this->keepShippingChoice();
        }

        $this->serviceBlocked = $exception->reason === 'service_area';
        $this->formError = match ($exception->reason) {
            'late_delivery' => (string) __('consumer_rights.late_delivery.required'),
            'shipping_required' => (string) __('store.checkout.shipping_required'),
            'shipping_expired' => (string) __('store.checkout.shipping_expired'),
            'service_area' => (string) __('store.checkout.service_area'),
            'commercial_info' => (string) __('store.checkout.commercial_info'),
            'legal_text' => $this->closedNotice(),
            'payment_region' => (string) __('order_page.checkout.payment_region'),
            'currency_unavailable' => $this->currencyUnavailableMessage($cart),
            CartNotReadyException::TOTALS_CHANGED => (string) __('checkout_pricing.totals_changed'),
            CartNotReadyException::NOT_SOLD_IN_ZONE => (string) __('checkout_pricing.not_sold_in_region'),
            'country_not_served' => (string) __('checkout_pricing.country_not_served'),
            CartNotReadyException::PRICES_CHANGED => null,
            'invalid_line' => (string) __('store.checkout.invalid_line'),
            'cart_changed' => (string) __('checkout_flow.cart_changed'),
            default => (string) __('store.checkout.empty'),
        };
    }

    /**
     * BLG-14a and BLG-15: a rate that exists but is too old means the prices are being updated; no rate at all means the source
     * could not be reached.
     */
    private function currencyUnavailableMessage(Cart $cart): string
    {
        return app(NewestFxRate::class)->newestOfAnyAge((string) $cart->currency_code) === null
            ? (string) __('store.checkout.currency_unavailable')
            : (string) __('checkout_pricing.rates_updating');
    }

    public function submit(): void
    {
        $this->formError = null;
        $this->priceChanges = [];
        $this->lineProblems = [];

        // A submit sent by a page opened before guest checkout was turned off says why and goes to the sign-in page.
        if ($this->requiresSignIn()) {
            $this->formError = (string) __('customer_identity.guest_checkout_disabled');

            $this->redirect(app(CustomerPanelPaths::class)->signIn());

            return;
        }

        $this->shortLineHash = null;
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            $placed = $this->orderOfOpenedCart();

            if ($placed instanceof Order) {
                $this->redirectToOrder($placed);

                return;
            }

            $this->formError = (string) __('store.checkout.empty');

            return;
        }

        if ($this->cartMovedElsewhere($cart)) {
            return;
        }

        $this->followPageLocale();
        $this->reconcileRegion();

        if ($this->regionNotice !== null && ! $this->regionConfirmed) {
            $this->formError = (string) __('product_extras.region.confirm_required');

            return;
        }

        $currentVersions = $this->currentLegalVersions();

        if ($currentVersions !== $this->shownLegalVersions) {
            $this->shownLegalVersions = $currentVersions;
            $this->acceptedLegal = [];
            $this->formError = (string) __('store.legal.changed');

            return;
        }

        $this->validate($this->checkoutRules(), $this->countryMessages());

        if ($this->measurementConfirmationMissing()) {
            return;
        }

        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            $this->formError = (string) __('store.checkout.empty');

            return;
        }

        if ($this->requestedDate !== '' && ! $this->requestedDateAllowed()) {
            $this->addError('requestedDate', (string) __('store.checkout.requested_date_early'));

            return;
        }

        $phone = $this->checkoutPhone();

        if ($phone === false) {
            $this->addError('phone', (string) __('customer.profile.phone_invalid'));

            return;
        }

        $limits = app(RateLimits::class)->values('forms');
        $limitKey = 'checkout:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limitKey, $limits['max'])) {
            $this->formError = RetryAfter::append((string) __('store.checkout.too_many'), $limitKey);

            return;
        }

        if ($this->coupon !== '' && app(CouponAttempts::class)->exhausted((string) request()->ip(), session()->getId())) {
            $this->formError = app(CouponAttempts::class)->refusalMessage((string) request()->ip(), session()->getId());

            return;
        }

        // MSF-02: nobody accepts a text they have not read. When the filled documents differ from what the page showed, they are shown
        // and the ticks are asked for again; when they cannot be made, the order below reports why.
        $preview = $this->currentLegalPreview($cart);

        // Two guards on what the buyer saw: the campaigns taken off (KMP-25) and the amount to pay (SPT-36). Without a preview
        // (a typed code just refused, missing details) the order below says why.
        $reductionsChanged = $preview !== null && $this->reductionsChanged();
        $totalHeld = $this->totalStillShown($cart, $preview['total_minor'] ?? null);

        if ($reductionsChanged || ! $totalHeld) {
            $this->formError = $reductionsChanged ? (string) __('checkout_pricing.totals_changed') : null;

            return;
        }

        if ($preview !== null && $preview['fingerprint'] !== $this->shownLegalFingerprint) {
            $this->formError = (string) __('checkout_legal.preview_ready');

            return;
        }

        $data = $this->checkoutData($phone);

        // Every attempt counts, not only a placed order (RD-M3-003).
        RateLimiter::hit($limitKey, $limits['decay_seconds']);

        // Read before the order empties the cart.
        $confirmationAsked = $this->asksMeasureConfirmation();
        $confirmationText = $this->measureConfirmationText();

        $order = $this->placeOrderOrRefuse($cart, $data);

        if (! $order instanceof Order) {
            return;
        }

        $this->orderPlaced = true;
        $this->noteMeasurementConfirmation($order, $confirmationAsked, $confirmationText);
        session()->forget(config()->string('coupons.link_session_key'));
        $this->forgetCheckoutDraft();

        if ($this->offersConsent() && filter_var($this->email, FILTER_VALIDATE_EMAIL) !== false) {
            $this->recordConsent(Auth::user() instanceof User ? Auth::user() : null, $this->email);
        }

        $this->rememberAddress();

        $this->dispatch('cart-updated');

        if ($order->payment_method->isCard() && $order->status === OrderStatus::PendingPayment) {
            $this->redirect(app(OrderLinks::class)->signedPage($order, 'card.payment'));

            return;
        }

        $this->redirect(app(OrderLinks::class)->signed($order), navigate: true);
    }
}
