<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Services\Regions\CountryZones;
use App\Settings\RegionSettings;
use Locale;

/**
 * Which countries the address book takes and how each writes an address (MUS-76): the shop's home country uses province and district
 * lists; every other selling country is typed text with its own postal code shape (`customers.address_formats`).
 */
final readonly class AddressFormats
{
    public function __construct(private RegionSettings $regions, private CountryZones $zones) {}

    /**
     * Selling countries plus the home country, named in the page language.
     *
     * @return array<string, string> ISO code => name
     */
    public function countries(): array
    {
        $names = [];

        foreach (array_unique([$this->regions->default_country, ...$this->zones->sellableCountries()]) as $code) {
            $name = Locale::getDisplayRegion('-'.$code, app()->getLocale());
            $names[$code] = in_array($name, ['', false], true) ? $code : $name;
        }

        asort($names, SORT_LOCALE_STRING);

        return $names;
    }

    public function isHome(string $country): bool
    {
        return $country === $this->regions->default_country;
    }

    public function postalCodePattern(string $country): string
    {
        return (string) $this->format($country)['postal_code'];
    }

    public function regionRequired(string $country): bool
    {
        return (bool) $this->format($country)['region_required'];
    }

    public function postalCodeFirst(string $country): bool
    {
        return (bool) $this->format($country)['postal_code_first'];
    }

    /**
     * @return array{postal_code: string, region_required: bool, postal_code_first: bool}
     */
    private function format(string $country): array
    {
        /** @var array<string, array{postal_code: string, region_required: bool, postal_code_first: bool}> $formats */
        $formats = config()->array('customers.address_formats');

        return $formats[$country] ?? $formats['default'];
    }
}
