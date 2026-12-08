<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Services\Pricing\PriceDisplay;
use ResourceBundle;

/**
 * The currencies the header menu shows (BLG-07): one per active zone, the one prices are printed in right now marked as current.
 * A zone whose currency has no rate yet is left out: prices cannot be shown in it (BLG-14a). A currency follows the delivery country, so choosing another one selects that zone's country through the region selector.
 */
final readonly class CurrencyChoices
{
    public function __construct(private PriceDisplay $prices, private RegionChoices $regions) {}

    /**
     * @return list<array{code: string, symbol: string, name: string, country: string|null, current: bool}> empty while no zone is active
     */
    public function options(): array
    {
        $current = $this->prices->currencyCode($this->prices->zone());
        $chosen = $this->regions->current();
        $choices = [];

        foreach ($this->regions->activeZones() as $zone) {
            $countries = array_filter(explode(',', (string) $zone->getAttribute('country_codes')));

            if (isset($choices[$zone->currency_code]) || $countries === [] || $this->prices->currencyUnavailable($zone)) {
                continue;
            }

            $choices[$zone->currency_code] = [
                'code' => $zone->currency_code,
                'symbol' => (string) $zone->getAttribute('currency_symbol'),
                'name' => $this->name($zone->currency_code),
                'country' => in_array($chosen, $countries, true) ? $chosen : reset($countries),
                'current' => $zone->currency_code === $current,
            ];
        }

        return array_values($choices);
    }

    /**
     * The currency named in the page language ("Türk Lirası"); the code itself when the system has no name for it.
     */
    private function name(string $code): string
    {
        $bundle = ResourceBundle::create(app()->getLocale(), 'ICUDATA-curr');
        $names = $bundle instanceof ResourceBundle ? $bundle->get('Currencies') : null;
        $entry = $names instanceof ResourceBundle ? $names->get($code) : null;
        $name = $entry instanceof ResourceBundle ? $entry->get(1) : null;

        return is_string($name) && $name !== '' ? $name : $code;
    }
}
