<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;
use Locale;

/**
 * The countries a dealer may apply from, for the dealership page (spec 098 §5): the active zones named in
 * `corporate.dealer_zones`, in their panel order, each under its own name from the Zones screen, with its currency and its
 * countries named in the page language. A country added to a zone in the panel shows on the page and its mirror.
 *
 * @phpstan-type Country array{code: string, name: string}
 * @phpstan-type Region array{key: string, name: string, currency_code: string, countries: list<Country>}
 */
final readonly class DealerNetwork
{
    public function __construct(private RegionChoices $regions, private Locales $locales, private TurkishText $text) {}

    /**
     * @return list<Region>
     */
    public function regions(string $locale): array
    {
        $keys = config()->array('corporate.dealer_zones');
        $regions = [];

        foreach ($this->regions->activeZones() as $zone) {
            $codes = array_values(array_filter(explode(',', (string) $zone->getAttribute('country_codes'))));

            if (! in_array($zone->code_key, $keys, true) || $codes === []) {
                continue;
            }

            $regions[] = [
                'key' => (string) $zone->code_key,
                'name' => $this->zoneName((int) $zone->id, $locale),
                'currency_code' => (string) $zone->currency_code,
                'countries' => $this->countries($codes, $locale),
            ];
        }

        return $regions;
    }

    /**
     * @param  list<Region>  $regions
     */
    public function countryCount(array $regions): int
    {
        return array_sum(array_map(static fn (array $region): int => count($region['countries']), $regions));
    }

    /**
     * The zone's name in the page language, else in the default language; the zone's key while neither is written.
     */
    private function zoneName(int $zoneId, string $locale): string
    {
        $names = DB::table('zone_translations')->where('zone_id', $zoneId)->pluck('name', 'locale')->all();

        return (string) ($names[$locale] ?? $names[$this->locales->default()->code] ?? '');
    }

    /**
     * @param  list<string>  $codes
     * @return list<Country>
     */
    private function countries(array $codes, string $locale): array
    {
        $names = [];

        foreach ($codes as $code) {
            $names[$code] = Locale::getDisplayRegion('-'.$code, $locale) ?: $code;
        }

        $countries = [];

        foreach ($this->text->sortLabels($names, $locale) as $code => $name) {
            $countries[] = ['code' => (string) $code, 'name' => $name];
        }

        return $countries;
    }
}
