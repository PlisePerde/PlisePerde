<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Checkout\CheckoutData;
use App\Data\Legal\FilledLegalDocument;
use App\Data\Shipping\ShippingOffer;
use App\Enums\PaymentMethod;
use App\Exceptions\Checkout\CartNotReadyException;
use App\Exceptions\Legal\LegalFillException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Production\RecipeException;
use App\Exceptions\Promotions\CouponException;
use App\Models\Cart;
use App\Services\Cart\CartService;
use App\Services\Checkout\CartDiscountSummary;
use App\Services\Checkout\DeliveryAddressFactory;
use App\Services\Checkout\DeliveryFieldRules;
use App\Services\Checkout\LegalPreview;
use App\Services\Legal\LegalAcceptances;
use App\Services\Promotions\CouponAttempts;
use App\Services\Promotions\CouponCodeNormalizer;
use App\Settings\CheckoutSettings;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;

/**
 * The filled contract and pre-information form of the payment page (MSF-02, MSF-03, SPT-29). Every render fills them again with the
 * current choices; when a single word, amount or version differs from what was shown, the ticks are cleared and asked for again.
 * The component declares the checkout fields, `cart`, `acceptedLegal`, `formError`, `methods()`, `offers()` and `forgetCart()`.
 */
trait PreviewsLegalDocuments
{
    use ExplainsCouponRefusal;

    /** The fingerprint of the texts the page shows now; null while none are shown. The order must match it. */
    #[Locked]
    public ?string $shownLegalFingerprint = null;

    /** The coupon, cart version and e-mail the preview already refused, so one mistyped code counts once against the coupon limit. */
    #[Locked]
    public ?string $refusedPreviewCoupon = null;

    /** What the buyer was told about that refused code, so pressing apply again says the same instead of "takes nothing off". */
    #[Locked]
    public ?string $refusedPreviewMessage = null;

    private bool $orderPlaced = false;

    /** @var array{documents: list<FilledLegalDocument>, fingerprint: string|null, total_minor: int, discount_minor: int, shipping_minor: int, tax_minor: int}|null the server's calculation of this request's choices */
    private ?array $calculation = null;

    /**
     * Opens the documents with the buyer's own details; says what is wrong when they cannot be made.
     */
    public function prepareLegalDocuments(): void
    {
        $this->formError = null;
        $this->reconcileRegion();
        $this->validate($this->checkoutRules(), $this->countryMessages());
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            $this->formError = (string) __('store.checkout.empty');

            return;
        }

        if ($this->checkoutPhone() === false) {
            $this->addError('phone', (string) __('customer.profile.phone_invalid'));

            return;
        }

        try {
            $this->buildLegalPreview($cart);
        } catch (CartNotReadyException $exception) {
            $this->reportNotReady($exception, $cart);
        } catch (CouponException $exception) {
            $this->formError = $this->couponMessage($exception);
        } catch (LegalFillException) {
            $this->formError = (string) __('store.checkout.commercial_info');
        } catch (InvalidConfigurationException|RecipeException $exception) {
            // A configuration the recipe cannot produce is logged for staff (URT-13).
            if ($exception instanceof RecipeException) {
                report($exception);
            }

            $this->formError = (string) __('store.checkout.unavailable');
        }
    }

    /**
     * Checks the typed code on its own, like the cart does: the order summary takes a code before any detail is filled in. A code
     * that holds is kept where a coupon link keeps it; the per buyer limits are checked again with the buyer's details at the order.
     */
    public function applyCoupon(): void
    {
        $this->resetErrorBag('couponInput');
        $cart = $this->cart;
        $code = CouponCodeNormalizer::normalize($this->couponInput);

        if (! $cart instanceof Cart) {
            return;
        }

        if ($code === '') {
            $this->addError('couponInput', (string) __('store.coupon.empty'));

            return;
        }

        $attempts = app(CouponAttempts::class);
        $visitor = [(string) request()->ip(), session()->getId()];

        if ($attempts->exhausted(...$visitor)) {
            $this->addError('couponInput', $attempts->refusalMessage(...$visitor));

            return;
        }

        $previous = $this->coupon;

        try {
            if (! app(CartDiscountSummary::class)->check($cart, $code)) {
                $this->addError('couponInput', (string) __('store.checkout.unavailable'));

                return;
            }

            $this->coupon = $code;
            $holds = $this->reductions()->usesCode($code);
        } catch (CouponException $exception) {
            $this->coupon = $previous;
            $attempts->record(...$visitor);
            $this->addError('couponInput', $this->couponMessage($exception));

            return;
        }

        // A code that holds but loses to a better campaign takes nothing off: keeping it as "applied" would mislead the buyer.
        if (! $holds) {
            $this->coupon = $previous;
            $this->addError('couponInput', (string) __('store.coupon.not_applied'));

            return;
        }

        session()->put(config()->string('coupons.link_session_key'), $code);
        $this->couponInput = '';
        $this->couponNotice = (string) __('checkout_flow.coupon_applied');
        $this->dispatch('cart-coupon-changed');
    }

    /**
     * Whether the code the order is priced with takes something off; a code that ended or lost to a better campaign shows as none.
     */
    public function couponApplied(): bool
    {
        return $this->coupon !== '' && $this->reductions()->usesCode(CouponCodeNormalizer::normalize($this->coupon));
    }

    public function removeCoupon(): void
    {
        session()->forget(config()->string('coupons.link_session_key'));
        $this->coupon = '';
        $this->couponInput = '';
        $this->couponNotice = null;
        $this->resetErrorBag('couponInput');
        $this->dispatch('cart-coupon-changed');
    }

    /**
     * The documents the page shows after this request; clears the ticks whenever they are not the ones ticked before.
     *
     * @return list<FilledLegalDocument>
     */
    private function refreshLegalDocuments(): array
    {
        $cart = $this->cart;
        $preview = $this->orderPlaced || ! $cart instanceof Cart ? null : $this->currentLegalPreview($cart);
        $this->calculation = $preview;
        $this->forgetNoticeOfCouponNoLongerTaken();
        $fingerprint = $preview['fingerprint'] ?? null;

        if (! $this->orderPlaced && $fingerprint !== $this->shownLegalFingerprint) {
            $this->shownLegalFingerprint = $fingerprint;
            $this->acceptedLegal = [];
        }

        return $preview['documents'] ?? [];
    }

    /**
     * A code shown as applied that has since ended, was refused for the new details or lost to a better campaign takes nothing off:
     * the box goes back to the field instead of calling it applied.
     */
    private function forgetNoticeOfCouponNoLongerTaken(): void
    {
        if ($this->couponNotice !== null && ! $this->orderPlaced && ! $this->reductions()->usesCode(CouponCodeNormalizer::normalize($this->coupon))) {
            $this->couponNotice = null;
        }
    }

    /**
     * The preview when everything it needs is filled in and orderable; null otherwise. The order itself reports why.
     *
     * @return array{documents: list<FilledLegalDocument>, fingerprint: string|null, total_minor: int, discount_minor: int, shipping_minor: int, tax_minor: int}|null
     */
    private function currentLegalPreview(Cart $cart): ?array
    {
        if (! $this->isOpenInLocale() || $this->checkoutPhone() === false || Validator::make($this->all(), $this->checkoutRules())->fails()) {
            return null;
        }

        if ($this->requestedDate !== '' && ! $this->requestedDateAllowed()) {
            return null;
        }

        try {
            return $this->buildLegalPreview($cart);
        } catch (CartNotReadyException|CouponException|LegalFillException|InvalidConfigurationException|RecipeException $exception) {
            // A configuration the recipe cannot produce is logged for staff (URT-13).
            if ($exception instanceof RecipeException) {
                report($exception);
            }

            return null;
        }
    }

    /**
     * A coupon tried here counts against the same limit as an order attempt, so the preview cannot be used to guess codes.
     *
     * @return array{documents: list<FilledLegalDocument>, fingerprint: string|null, total_minor: int, discount_minor: int, shipping_minor: int, tax_minor: int}|null
     */
    private function buildLegalPreview(Cart $cart): ?array
    {
        $attempts = app(CouponAttempts::class);
        $attempt = $this->couponAttemptKey($cart);

        if ($this->coupon !== '' && ($this->refusedPreviewCoupon === $attempt || $attempts->exhausted((string) request()->ip(), session()->getId()))) {
            return null;
        }

        try {
            return app(LegalPreview::class)->for($cart, $this->checkoutData($this->checkoutPhone() ?: null));
        } catch (CouponException $exception) {
            $this->countRefusedCoupon($cart, $exception);

            throw $exception;
        }
    }

    /**
     * One refused code counts once, whether the preview or the order refused it first.
     */
    private function countRefusedCoupon(Cart $cart, CouponException $exception): void
    {
        $attempt = $this->couponAttemptKey($cart);
        $this->refusedPreviewMessage = $this->couponMessage($exception);

        if ($this->refusedPreviewCoupon !== $attempt) {
            $this->refusedPreviewCoupon = $attempt;
            app(CouponAttempts::class)->record((string) request()->ip(), session()->getId());
        }
    }

    private function couponAttemptKey(Cart $cart): string
    {
        return hash('sha256', $this->coupon.'|'.$cart->version.'|'.$this->email);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function checkoutRules(): array
    {
        return [
            ...app(DeliveryFieldRules::class)->for($this->isDomestic(), $this->provinceId, app(CheckoutSettings::class)->order_note_max_length, $this->addressCountry()),
            ...$this->billingRules(),
            ...$this->countryRules(),
            'coupon' => ['nullable', 'string', 'max:64'],
            // ODM-06: nothing to pay, nothing to choose; the payment stage is skipped.
            'paymentMethod' => $this->shownTotalMinor === 0 ? ['nullable'] : ['required', 'in:'.implode(',', array_keys($this->methods()))],
            ...$this->visitRules(),
            'shippingQuote' => $this->shippingIsSetUp() ? ['required', 'in:'.implode(',', array_map(static fn (ShippingOffer $offer): string => $offer->publicId, $this->offers()))] : ['nullable'],
        ];
    }

    /**
     * The typed phone in E.164; null when none was typed, false when it is not a phone number.
     */
    private function checkoutPhone(): string|false|null
    {
        if ($this->phone === '') {
            return null;
        }

        // The country picker beside the field reads a number written without a country code; a leading + or 00 always wins.
        return $this->phoneE164($this->phone) ?? false;
    }

    /**
     * The one set of choices the preview shows and the order is placed with. Call it only after the rules passed.
     */
    private function checkoutData(?string $phone): CheckoutData
    {
        $country = $this->countryCode === '' ? $this->cartCountry() : $this->countryCode;

        return new CheckoutData(
            requestKey: $this->requestKey,
            email: $this->email === '' ? null : $this->email,
            phone: $phone,
            firstName: $this->firstName,
            lastName: $this->lastName,
            shipping: app(DeliveryAddressFactory::class)->make($country, $this->isDomestic(), $this->all(), $phone)->withNationalId($this->savedAddressNationalId()),
            billing: $this->billingAddress($country),
            paymentMethod: PaymentMethod::tryFrom($this->paymentMethod) ?? PaymentMethod::BankTransfer,
            customerNote: $this->note === '' ? null : $this->note,
            shippingQuoteId: $this->shippingQuote === '' ? null : $this->shippingQuote,
            acceptedLegalCodes: $this->acceptedLegal,
            ip: request()->ip(),
            couponCode: $this->coupon === '' ? null : $this->coupon,
            userAgent: request()->userAgent(),
            requestedDeliveryDate: $this->requestedDate === '' ? null : $this->requestedDate,
            legalFingerprint: $this->shownLegalFingerprint ?? '',
            cartVersion: $this->seenCartVersion,
            visitDate: $this->offersVisitPreference() ? $this->visitDate : null,
            visitSlot: $this->offersVisitPreference() ? $this->visitSlot : null,
            acceptedLateDeliveryDate: $this->acceptedLateDeliveryDate(),
            serviceEarlyStartRequested: $this->serviceEarlyStartRequested(),
        );
    }

    /**
     * The order, its texts and its mails are in the language the buyer is reading the contract in (YSL-23): a cart opened in another
     * language takes the language of this page. A shop with no text to accept has nothing to keep in step.
     */
    private function followPageLocale(): void
    {
        $cart = $this->cart;

        if ($cart instanceof Cart && $cart->locale !== app()->getLocale() && app(LegalAcceptances::class)->hasDocumentsToAccept()) {
            app(CartService::class)->useLocale($cart, app()->getLocale());
            $this->forgetCart();
        }
    }

    /**
     * Why a code was refused, with the missing basket amount when that is the condition (error-empty-states.md, coupon).
     */
}
