<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Customers\AddressPlaces;
use Livewire\Attributes\Renderless;

/**
 * The "type a district" boxes of the checkout and appointment addresses (x-store.address-autocomplete): the suggestions come from the shop's own
 * province and district tables, and choosing one sets both selects, which stay editable. The component names its boxes and declares the id properties.
 */
trait SearchesAddressPlaces
{
    /**
     * Combobox id => the province and district properties it fills.
     *
     * @return array<string, array{string, string}>
     */
    abstract protected function placeBoxes(): array;

    /** Only the list of one box changes, so the (expensive) page is not rendered again. */
    #[Renderless]
    public function searchPlaces(string $box, string $query): void
    {
        if (isset($this->placeBoxes()[$box])) {
            $this->dispatch('store-combobox-options', id: $box, options: app(AddressPlaces::class)->search($query));
        }
    }

    public function choosePlace(string $box, string $districtId): void
    {
        $place = app(AddressPlaces::class)->placeOfDistrict((int) $districtId);

        if (! isset($this->placeBoxes()[$box]) || $place === null) {
            return;
        }

        [$province, $district] = $this->placeBoxes()[$box];
        $this->{$province} = (string) $place['province'];
        $this->{$district} = (string) $place['district'];
        $this->resetErrorBag([$province, $district]);

        if (method_exists($this, 'updated')) {
            $this->updated($district);
        }
    }
}
