<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Actions\Regions\ApplyDeliveryRegion;
use App\Data\Checkout\AddressData;
use App\Enums\CustomerType;
use App\Exceptions\Customers\AddressException;
use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Models\Zone;
use App\Services\Checkout\BillingAddressFactory;
use App\Services\Checkout\BillingRules;
use App\Services\Customers\AddressBook;
use App\Services\Customers\AddressFormats;
use App\Services\Customers\AddressPlaces;
use App\Services\Customers\MemberContact;
use App\Services\Identity\PhoneCountries;
use App\Services\Identity\PhoneDisplay;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Regions\CartDeliveryCountry;
use App\Services\Regions\CountryZones;
use App\Services\Regions\DeliveryZones;
use App\Services\Regions\RegionChoices;
use App\Settings\ContactSettings;
use App\Settings\RegionSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Locale;

/**
 * Where the order goes: saved and typed delivery addresses, the billing address and the delivery country that decides the zone.
 * The component declares the address properties, `cart`, `paymentMethod`, `shippingQuote`, `methods()`, `offers()` and `forgetCart()`.
 */
trait ManagesCheckoutAddress
{
    /**
     * @return array<int, string> active Turkish provinces, id => name
     */
    public function provinces(): array
    {
        return app(AddressPlaces::class)->provinces();
    }

    /**
     * @return array<int, string> active districts of a province, id => name
     */
    public function districts(string $provinceId): array
    {
        return app(AddressPlaces::class)->districts((int) $provinceId);
    }

    /**
     * A member's saved addresses, newest first; the default delivery address first of all.
     *
     * @return array<string, string> public id => label
     */
    public function savedAddresses(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        return CustomerAddress::bookOf($user->id)
            ->mapWithKeys(static fn (CustomerAddress $address): array => [$address->public_id => ($address->label ?? $address->address_line1).' · '.$address->first_name.' '.$address->last_name])->all();
    }

    /**
     * Q-125: the T.C. identity number saved with the chosen address of the signed-in member (null when none is chosen or none was given);
     * it only travels to the invoice address of a person, where the order stores it encrypted.
     */
    protected function savedAddressNationalId(): ?string
    {
        $user = Auth::user();
        $address = $this->savedAddress === '' || ! $user instanceof User ? null : CustomerAddress::ownedBy($user->id, $this->savedAddress);

        return $address instanceof CustomerAddress && $address->national_id !== null && $address->national_id !== '' ? $address->national_id : null;
    }

    /**
     * Picking a saved address fills the delivery fields; only the signed-in member's own addresses can be chosen.
     */
    public function updatedSavedAddress(string $publicId): void
    {
        $user = Auth::user();
        $address = $publicId === '' || ! $user instanceof User ? null : CustomerAddress::ownedBy($user->id, $publicId);

        if (! $address instanceof CustomerAddress) {
            $this->savedAddress = '';

            return;
        }

        // A saved address stays usable after its sales region is switched off (BLG-11b); one in a country no region holds does not.
        if (! app(DeliveryZones::class)->forBuyer($address->country_code, $user->id) instanceof Zone) {
            $this->savedAddress = '';
            $this->addError('countryCode', (string) __('checkout_pricing.country_not_served'));

            return;
        }

        $home = app(AddressFormats::class)->isHome($address->country_code);
        $this->countryCode = $address->country_code;
        $this->foreignProvince = $home ? '' : (string) $address->region_text;
        $this->foreignDistrict = $home ? '' : (string) $address->city_text;
        $this->firstName = $address->first_name;
        $this->lastName = $address->last_name;
        $this->fillPhone($address->phone);
        $this->provinceId = (string) $address->province_id;
        $this->districtId = (string) $address->district_id;
        $this->addressLine = $address->address_line1.($address->address_line2 !== null ? ' '.$address->address_line2 : '');
        $this->postalCode = (string) $address->postal_code;
        $this->saveToBook = false;
        $this->reconcileRegion();
    }

    /**
     * A signed-in customer does not type again what the account holds; fields already filled (from a saved address) are kept.
     */
    protected function prefillMemberContact(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $contact = app(MemberContact::class)->of($user);
        $this->firstName = $this->firstName !== '' ? $this->firstName : $contact['first_name'];
        $this->lastName = $this->lastName !== '' ? $this->lastName : $contact['last_name'];
        $this->email = $this->email !== '' ? $this->email : $contact['email'];

        if ($this->phone === '') {
            $this->fillPhone($contact['phone']);
        }
    }

    public function updatedProvinceId(): void
    {
        $this->districtId = '';
    }

    public function updatedBillingProvinceId(): void
    {
        $this->billingDistrictId = '';
    }

    /**
     * Keeps the delivery address in the address book when the member ticked the box and the order went through (SPT-23); a foreign
     * address that does not fit its country's shape is simply not kept (MUS-76).
     */
    private function rememberAddress(): void
    {
        $user = Auth::user();
        $phone = $this->phone === '' ? null : $this->phoneE164($this->phone);

        if (! $this->saveToBook || ! $user instanceof User || $phone === null) {
            return;
        }

        try {
            app(AddressBook::class)->save($user, [
                'customer_type' => CustomerType::Individual->value, 'first_name' => $this->firstName, 'last_name' => $this->lastName, 'phone' => $phone,
                'country_code' => $this->cartCountryChoice(),
                'province_id' => (int) $this->provinceId, 'district_id' => (int) $this->districtId, 'address_line1' => $this->addressLine,
                'region_text' => $this->foreignProvince, 'city_text' => $this->foreignDistrict,
                'postal_code' => $this->postalCode === '' ? null : $this->postalCode,
            ]);
        } catch (AddressException) {
            // The order is already placed; the address book is only a convenience.
        }
    }

    private function cartCountryChoice(): string
    {
        return $this->countryCode === '' ? $this->cartCountry() : $this->countryCode;
    }

    /**
     * The country the delivery (and invoice) address is in.
     */
    private function addressCountry(): string
    {
        return $this->isDomestic() ? app(RegionSettings::class)->default_country : $this->countryCode;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function billingRules(): array
    {
        return app(BillingRules::class)->for($this->isDomestic(), $this->billingSame, $this->billingType === CustomerType::Corporate->value, $this->billingProvinceId, $this->addressCountry());
    }

    private function billingAddress(string $country): ?AddressData
    {
        return app(BillingAddressFactory::class)->make($country, $this->isDomestic(), $this->all());
    }

    /**
     * Delivery countries the visitor may pick; empty (no selector) while the shop sells to one country only (BLG-07).
     *
     * @return array<string, string> country code => name in the page language
     */
    public function countries(): array
    {
        $countries = app(RegionChoices::class)->countries();

        if (! $this->isClosedSavedCountry($this->countryCode)) {
            return $countries;
        }

        // The picked country is not on sale, so it is listed here, beside the home country, to be seen and changed.
        $home = app(RegionSettings::class)->default_country;
        $codes = array_unique([$home, ...array_keys($countries), $this->countryCode]);

        return array_combine($codes, array_map(static fn (string $code): string => Locale::getDisplayRegion('-'.$code, app()->getLocale()) ?: $code, $codes));
    }

    /**
     * The warning shown while the delivery goes to a switched-off sales region through a saved address (BLG-11b).
     */
    public function closedRegionNotice(): ?string
    {
        return $this->isClosedSavedCountry($this->countryCode) ? (string) __('checkout_pricing.closed_region_saved_address') : null;
    }

    private function isClosedSavedCountry(string $countryCode): bool
    {
        $userId = Auth::id();

        return $countryCode !== '' && is_int($userId) && app(DeliveryZones::class)->closedZoneOf($countryCode, $userId) instanceof Zone;
    }

    /**
     * BLG-11: only a country of an active zone can receive an order, besides the closed country of a member's saved address
     * (BLG-11b); the selector offers no other, and the server refuses one sent by hand with a message that says so.
     *
     * @return array<string, list<mixed>>
     */
    private function countryRules(): array
    {
        $allowed = ['', ...app(CountryZones::class)->sellableCountries(), ...($this->isClosedSavedCountry($this->countryCode) ? [$this->countryCode] : [])];

        return ['countryCode' => ['nullable', 'string', 'size:2', Rule::in($allowed)]];
    }

    /**
     * @return array<string, string>
     */
    private function countryMessages(): array
    {
        return ['countryCode.in' => (string) __('checkout_pricing.country_not_served'), 'countryCode.size' => (string) __('checkout_pricing.country_not_served')];
    }

    /**
     * Where a buyer from a country the shop does not serve can still reach it.
     *
     * @return list<array{url: string, label: string}>
     */
    public function contactChannels(): array
    {
        $contact = app(ContactSettings::class);
        $chat = app(WhatsAppChatLink::class);
        $channels = [];

        if ($contact->email !== '') {
            $channels[] = ['url' => 'mailto:'.$contact->email, 'label' => $contact->email];
        }

        if ($contact->phone_e164 !== '') {
            $channels[] = ['url' => 'tel:'.$contact->phone_e164, 'label' => $contact->phone_display !== '' ? $contact->phone_display : $contact->phone_e164];
        }

        if ($chat->canOpen($contact->whatsapp_e164)) {
            $channels[] = ['url' => $chat->to($contact->whatsapp_e164), 'label' => 'WhatsApp'];
        }

        return $channels;
    }

    public function isDomestic(): bool
    {
        return $this->countryCode === '' || $this->countryCode === app(RegionSettings::class)->default_country;
    }

    /**
     * BLG-09: the country the goods go to decides the zone. When it differs from the zone the cart is priced in, the cart moves to the
     * new zone (currency, VAT mode, shipping), the visitor is told why the prices changed and must confirm the new total.
     */
    public function updatedCountryCode(): void
    {
        $this->reconcileRegion();

        // Until a number is typed, the phone's country code follows the country the goods go to.
        if ($this->phone === '' && array_key_exists($this->countryCode, $this->phoneCountryOptions())) {
            $this->phoneCountry = $this->countryCode;
        }
    }

    /**
     * A stored number (E.164) goes into the field the way the picker reads it: its country chosen, its national digits typed.
     */
    private function fillPhone(?string $e164): void
    {
        $this->phone = app(PhoneDisplay::class)->forField($e164);
        $this->phoneCountry = app(PhoneCountries::class)->of($e164);
    }

    private function reconcileRegion(): void
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart || $this->countryCode === '') {
            return;
        }

        $currency = app(ApplyDeliveryRegion::class)->handle($cart, $this->countryCode);

        if ($currency === null) {
            return;
        }

        $this->forgetCart();
        $this->regionNotice = (string) __('product_extras.region.updated', ['currency' => $currency]);
        $this->regionConfirmed = false;
        $this->paymentMethod = array_keys($this->methods())[0] ?? '';
        $this->shippingQuote = $this->offers()[0]->publicId ?? '';
    }

    private function cartCountry(): string
    {
        return app(CartDeliveryCountry::class)->of($this->cart);
    }
}
