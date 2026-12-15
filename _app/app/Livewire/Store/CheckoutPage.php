<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Checkout\PlaceOrder;
use App\Data\Checkout\CartReductions;
use App\Data\Shipping\ShippingOffer;
use App\Enums\CustomerType;
use App\Livewire\Concerns\ChoosesPhoneCountry;
use App\Livewire\Concerns\ConfirmsCheckoutTotals;
use App\Livewire\Concerns\ConfirmsLateDelivery;
use App\Livewire\Concerns\ConfirmsMeasurements;
use App\Livewire\Concerns\ConfirmsServiceEarlyStart;
use App\Livewire\Concerns\GuardsCheckoutCart;
use App\Livewire\Concerns\HandlesCheckoutServiceArea;
use App\Livewire\Concerns\ManagesCartLines;
use App\Livewire\Concerns\ManagesCheckoutAddress;
use App\Livewire\Concerns\ManagesCheckoutConsent;
use App\Livewire\Concerns\ManagesCheckoutStages;
use App\Livewire\Concerns\PlacesCheckoutOrder;
use App\Livewire\Concerns\PreviewsLegalDocuments;
use App\Livewire\Concerns\RemembersCheckoutDraft;
use App\Livewire\Concerns\SchedulesInstallationVisit;
use App\Livewire\Concerns\SearchesAddressPlaces;
use App\Livewire\Concerns\ShowsCheckoutOffer;
use App\Livewire\Concerns\ShowsGroupChangeNotice;
use App\Livewire\Concerns\SummarisesCheckoutStages;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CurrentCart;
use App\Services\Checkout\CartDiscountSummary;
use App\Services\Dealers\DealerBillingProfile;
use App\Services\Legal\LegalAcceptances;
use App\Services\Pricing\PriceDisplay;
use App\Services\Promotions\CouponAttempts;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Shipping\ShippingCharge;
use App\Settings\CheckoutSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The /odeme/ page: contact, delivery address and payment choice. The browser sends choices only; PlaceOrder prices
 * the cart again on the server (MSF-06). One request key per page load makes a double click create one order (SCO-04).
 */
final class CheckoutPage extends Component
{
    use ChoosesPhoneCountry;
    use ConfirmsCheckoutTotals;
    use ConfirmsLateDelivery;
    use ConfirmsMeasurements;
    use ConfirmsServiceEarlyStart;
    use GuardsCheckoutCart;
    use HandlesCheckoutServiceArea, ManagesCartLines {
        HandlesCheckoutServiceArea::lineNotice insteadof ManagesCartLines;
        ManagesCartLines::reductions as private cartReductions;
    }
    use ManagesCheckoutAddress;
    use ManagesCheckoutConsent;
    use ManagesCheckoutStages;
    use PlacesCheckoutOrder;
    use PreviewsLegalDocuments;
    use RemembersCheckoutDraft;
    use SchedulesInstallationVisit;
    use SearchesAddressPlaces;
    use ShowsCheckoutOffer;
    use ShowsGroupChangeNotice;
    use SummarisesCheckoutStages;

    /** The line the last confirmation could not reserve stock for (STK-19); the summary marks it. */
    #[Locked]
    public ?string $shortLineHash = null;

    public ?string $couponNotice = null;

    public string $neighbourhood = '';

    public string $directions = '';

    /** The idempotency key of this checkout; the browser never chooses it. */
    #[Locked]
    public string $requestKey = '';

    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $phone = '';

    public string $countryCode = '';

    public string $foreignProvince = '';

    public string $foreignDistrict = '';

    public ?string $regionNotice = null;

    public bool $regionConfirmed = false;

    public string $provinceId = '';

    public string $districtId = '';

    /** The last attempt was refused because a service cannot reach the delivery address (HZM-06). */
    public bool $serviceBlocked = false;

    public string $savedAddress = '';

    public string $shippingQuote = '';

    public bool $saveToBook = false;

    public string $addressLine = '';

    public string $postalCode = '';

    public bool $billingSame = true;

    public string $billingType = CustomerType::Individual->value;

    public string $billingCompany = '';

    public string $billingTaxOffice = '';

    public string $billingTaxNumber = '';

    public string $billingProvinceId = '';

    public string $billingDistrictId = '';

    public string $billingProvince = '';

    public string $billingDistrict = '';

    public string $billingAddressLine = '';

    public string $billingPostalCode = '';

    public string $note = '';

    public string $requestedDate = '';

    /** The code the order is priced with; set only by a code that held (the box in the summary) or by a coupon link. */
    public string $coupon = '';

    /** What the buyer is typing in the summary's coupon box. */
    public string $couponInput = '';

    public string $paymentMethod = '';

    /** @var list<string> */
    public array $acceptedLegal = [];

    /** @var list<int> the contract versions the buyer was shown; a newer one sends the boxes back unticked */
    #[Locked]
    public array $shownLegalVersions = [];

    public bool $consentEmail = false;

    public bool $consentSms = false;

    public bool $consentWhatsapp = false;

    public ?string $formError = null;

    /** @var list<array{name: string, message: string, url: string}> the lines that stopped the last order attempt (ERR-14) */
    public array $lineProblems = [];

    /** @var list<array{name: string, old: string, new: string}> */
    public array $priceChanges = [];

    /** What the summary showed as taken off; null before the first render (KMP-25). */
    #[Locked]
    public ?string $shownReductions = null;

    public function mount(): void
    {
        if ($this->requiresSignIn()) {
            session()->put('url.intended', url()->current());
            $this->redirect(app(CustomerPanelPaths::class)->signIn());

            return;
        }

        $this->followPageLocale();
        // SPT-33: one ULID per page load, so a double click or a retried request is the same order.
        $this->requestKey = (string) Str::ulid();
        $this->shownLegalVersions = $this->currentLegalVersions();
        $this->coupon = (string) session()->get(config()->string('coupons.link_session_key'), '');
        $methods = array_keys($this->methods());
        $this->paymentMethod = $methods[0] ?? '';
        $this->note = (string) $this->cart?->customer_note;
        $this->takeGroupChangeNotice($this->cart);
        $this->shippingQuote = $this->offers()[0]->publicId ?? '';
        $this->countryCode = $this->cartCountry();
        $default = Auth::user() instanceof User ? CustomerAddress::defaultShippingOf((int) Auth::id())?->public_id : null;

        if (is_string($default)) {
            $this->savedAddress = $default;
            $this->updatedSavedAddress($default);
        }

        $this->prefillMemberContact();
        $this->syncConsentBoxes();
        $this->prefillDealerBilling();
        $this->openCart();
        $this->prefillServicePlace();
        $this->restoreCheckoutDraft();
    }

    /**
     * An approved dealer starts with the corporate invoice filled from the application (TD-209); the tax office is not asked in it, so it stays empty.
     */
    private function prefillDealerBilling(): void
    {
        $profile = Auth::user() instanceof User ? app(DealerBillingProfile::class)->of((int) Auth::id()) : null;

        if ($profile === null || $this->billingCompany !== '') {
            return;
        }

        $this->billingType = CustomerType::Corporate->value;
        $this->billingCompany = $profile['company'];
        $this->billingTaxNumber = $profile['tax_number'];
    }

    /**
     * MUS-17: guests order only while `checkout.guest_checkout_enabled` is on.
     */
    private function requiresSignIn(): bool
    {
        return ! Auth::check() && ! app(CheckoutSettings::class)->guest_checkout_enabled;
    }

    /**
     * @return list<int>
     */
    private function currentLegalVersions(): array
    {
        return array_column(app(LegalAcceptances::class)->required(app()->getLocale()), 'version_id');
    }

    #[Computed]
    public function cart(): ?Cart
    {
        return app(CurrentCart::class)->find();
    }

    #[Computed]
    public function count(): int
    {
        $cart = $this->cart;

        return $cart instanceof Cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /**
     * Why a stage cannot be left yet, beyond its field rules.
     */
    private function stageBlocker(int $stage): ?string
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return (string) __('store.checkout.empty');
        }

        return match ($stage) {
            1 => match (true) {
                $this->checkoutPhone() === false => (string) __('customer.profile.phone_invalid'),
                $this->regionNotice !== null && ! $this->regionConfirmed => (string) __('product_extras.region.confirm_required'),
                $this->cartItems->contains(fn (CartItem $item): bool => $this->serviceUnreachable($item)) => (string) __('store.checkout.service_area'),
                default => null,
            },
            2 => $this->requestedDate !== '' && ! $this->requestedDateAllowed() ? (string) __('store.checkout.requested_date_early') : null,
            4 => match (true) {
                array_diff(array_column($this->legalDocuments(), 'code'), $this->acceptedLegal) !== [] => (string) __('store.legal.required'),
                $this->lateDeliveryBlocksStage() => (string) __('consumer_rights.late_delivery.required'),
                default => null,
            },
            default => null,
        };
    }

    /**
     * The amounts of the summary stage: the server's own calculation of the current choices, with the reductions it applies.
     *
     * @return array{discount: string|null, vat: string|null, vatIncluded: bool, total: string}|null null until the choices can be calculated
     */
    public function calculatedTotals(): ?array
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart || $this->calculation === null) {
            return null;
        }

        // The discount is shown the way the cart shows it (with VAT where the zone shows prices with VAT), not as the net amount stored on the order.
        $discountShown = $this->calculation['discount_minor'] > 0 ? $this->reductions()->discountShownMinor : 0;

        return [
            'discount' => $discountShown > 0 ? $this->formatTotal($cart, $discountShown) : null,
            // The tax the contract states, shipping included (MSF-23).
            'vat' => $this->calculation['tax_minor'] > 0 ? $this->formatTotal($cart, $this->calculation['tax_minor']) : null,
            'vatIncluded' => app(PriceDisplay::class)->includesTax(app(PriceDisplay::class)->zone($cart)),
            'total' => $this->formatTotal($cart, $this->calculation['total_minor']),
        ];
    }

    /**
     * The campaigns for this page's choices: the typed code, the contact (for per buyer limits) and the chosen carrier.
     */
    protected function reductions(): CartReductions
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return CartReductions::none();
        }

        $offer = collect($this->offers())->firstWhere('publicId', $this->shippingQuote);
        $shipping = $offer instanceof ShippingOffer ? app(ShippingCharge::class)->forCart($cart, $offer->amountMinor)['ex_tax'] : 0;
        $coupon = $this->coupon === '' || app(CouponAttempts::class)->exhausted((string) request()->ip(), session()->getId()) ? null : $this->coupon;
        $phone = $this->checkoutPhone();

        return app(CartDiscountSummary::class)->for($cart, $shipping, $offer instanceof ShippingOffer ? $offer->carrierCode : null, $coupon, $this->email === '' ? null : $this->email, is_string($phone) ? $phone : null);
    }

    /**
     * Whether what is taken off differs from what the summary showed; the new one is remembered, so a second confirmation passes.
     */
    private function reductionsChanged(): bool
    {
        if ($this->shownReductions === null) {
            return false;
        }

        $now = $this->reductions()->signature;
        $changed = $now !== $this->shownReductions;
        $this->shownReductions = $now;

        return $changed;
    }

    /**
     * The dates the delivery estimate of the summary is written from (URT-29); null when no date can be promised.
     *
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}|null
     */
    public function deliveryRange(): ?array
    {
        return $this->estimatedRange();
    }

    protected function placeBoxes(): array
    {
        return ['deliveryPlace' => ['provinceId', 'districtId'], 'billingPlace' => ['billingProvinceId', 'billingDistrictId']];
    }

    public function render(): View
    {
        $documents = $this->refreshLegalDocuments();
        $this->rememberSeenCart();
        $this->rememberLateDeliveryDate();
        $this->revalidateStages();
        $this->shownTotalMinor = $this->calculation['total_minor'] ?? $this->shownTotalMinor;

        $this->shownReductions = $this->reductions()->signature;

        return view('livewire.store.checkout-page', ['legalPreview' => $documents]);
    }
}
