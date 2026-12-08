<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Services\ServiceOffer;
use App\Models\CustomerAddress;
use App\Models\District;
use App\Models\Province;
use App\Services\Cart\CurrentCart;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\WizardTotals;
use App\Services\Regions\CountryZones;
use App\Services\Services\ServiceArea;
use App\Services\Services\ServiceLines;
use App\Settings\ContactSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * The installation and measurement services of the product wizard: the service address, the offers for it and the chosen lines.
 * The component declares `serviceKinds`, `serviceProvinceId`, `serviceDistrictId`, `quantity` and `groupId()`.
 *
 * @property-read list<ServiceOffer> $serviceOffers
 * @property-read string $serviceProvinceNames
 * @property-read string|null $whatsappLink
 */
trait ManagesWizardServices
{
    /**
     * A member who saved a default delivery address starts with it, so the service check needs no typing (HZM-05).
     */
    private function prefillServiceAddress(): void
    {
        $userId = Auth::id();
        $address = $userId === null ? null : CustomerAddress::defaultShippingOf((int) $userId);

        // What was chosen for this cart wins over the address book (HZM-05).
        $cart = app(CurrentCart::class)->find();
        [$province, $district] = $cart?->service_province_id !== null
            ? [$cart->service_province_id, $cart->service_district_id]
            : [$address?->province_id, $address?->district_id];

        if ($province !== null && $district !== null) {
            $this->serviceProvinceId = (string) $province;
            $this->serviceDistrictId = (string) $district;
        }
    }

    public function updatedServiceProvinceId(): void
    {
        $this->serviceDistrictId = '';
    }

    public function toggleService(string $kind): void
    {
        if (! in_array($kind, config()->array('wizard.service_kinds'), true)) {
            return;
        }

        $this->serviceKinds = in_array($kind, $this->serviceKinds, true) ? array_values(array_diff($this->serviceKinds, [$kind])) : [...$this->serviceKinds, $kind];
    }

    /**
     * @return list<ServiceOffer>
     */
    #[Computed]
    public function serviceOffers(): array
    {
        $province = $this->serviceProvinceId === '' ? null : (int) $this->serviceProvinceId;
        $district = $this->serviceDistrictId === '' ? null : (int) $this->serviceDistrictId;

        $offers = app(ServiceLines::class)->offers($province, $district, $this->groupId());

        // The visitor's region is estimated as the prices are (BLG-06); the shop's teams work in its home country only (SHB-13).
        return $this->shopsAbroad() ? array_map(static fn (ServiceOffer $offer): ServiceOffer => new ServiceOffer($offer->kind, $offer->productId, $offer->name, $offer->unitNetMinor, $offer->perUnit, false, 'abroad', $offer->enteredUnitMinor), $offers) : $offers;
    }

    private function shopsAbroad(): bool
    {
        $home = app(CountryZones::class)->home();

        return $home !== null && app(PriceDisplay::class)->zone()?->id !== $home->id;
    }

    /**
     * The services chosen and still offered for the address, with their line totals for the shown quantity (SHB-14).
     *
     * @return list<array{name: string, totalMinor: int, enteredMinor?: int}>
     */
    #[Computed]
    public function chosenServices(): array
    {
        $lines = [];

        foreach ($this->serviceOffers as $offer) {
            if ($offer->available && in_array($offer->kind, $this->serviceKinds, true)) {
                $lines[] = ['name' => $offer->name] + app(WizardTotals::class)->service($offer, $this->quantity);
            }
        }

        return $lines;
    }

    /**
     * @return Collection<int, Province>
     */
    #[Computed]
    public function serviceProvinces(): Collection
    {
        return Province::activeByName();
    }

    /**
     * @return Collection<int, District>
     */
    #[Computed]
    public function serviceDistricts(): Collection
    {
        return $this->serviceProvinceId === '' ? new Collection : District::activeOf((int) $this->serviceProvinceId);
    }

    /**
     * Names of the provinces that take appointments, read once for every "unavailable" notice of the page.
     */
    #[Computed]
    public function serviceProvinceNames(): string
    {
        return collect(app(ServiceArea::class)->provinces())->pluck('name')->implode(', ');
    }

    /**
     * Click-to-chat address of the shop's WhatsApp number; null when no number is set.
     */
    #[Computed]
    public function whatsappLink(): ?string
    {
        $number = app(ContactSettings::class)->whatsapp_e164;
        $link = app(WhatsAppChatLink::class);

        return $link->canOpen($number) ? $link->to($number) : null;
    }
}
