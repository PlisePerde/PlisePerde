<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Province;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Locale;

/**
 * The countries a dealer may apply from, for the dealership page (spec 098 §5): the active zones named in
 * `corporate.dealer_zones`, in their panel order, each under its own name from the Zones screen, with its currency and its
 * countries named in the page language. A country added to a zone in the panel shows on the page and its mirror.
 *
 * The network board (spec 108, ADR-0846) adds the home country's provinces with their plate codes, and the European countries: those of
 * the dealer zones outside the home country and the extra countries of `general.dealer_extra_countries`, which the shop does not sell
 * to but takes applications from; the featured ones (`general.dealer_featured_countries`) come first, in their setting order.
 *
 * @phpstan-type Country array{code: string, name: string}
 * @phpstan-type Region array{key: string, name: string, currency_code: string, countries: list<Country>}
 * @phpstan-type Plate array{code: string, name: string}
 * @phpstan-type Place array{code: string, name: string, zone: string|null, currency_code: string|null}
 * @phpstan-type Network array{home: Place|null, provinces: list<Plate>, featured: list<Place>, others: list<Place>, facts: array<string, string>}
 */
final readonly class DealerNetwork
{
    /** The stops from the form to a dealer price, as the application runs today (b2b.md B2B-49…51, B2B-04, B2B-18); the page and its mirror list them in this order. */
    public const array APPLICATION_STEPS = ['apply', 'review', 'decision', 'account', 'order'];

    public function __construct(private RegionChoices $regions, private Locales $locales, private TurkishText $text, private GeneralSettings $general) {}

    /**
     * The board: null while no dealer zone is active and no extra country is set.
     *
     * @return Network|null
     */
    public function network(string $locale): ?array
    {
        $home = config()->string('invoicing.domestic_country');
        $places = [];

        foreach ($this->regions($locale) as $region) {
            foreach ($region['countries'] as $country) {
                $places[$country['code']] = $country + ['zone' => $region['name'], 'currency_code' => $region['currency_code']];
            }
        }

        foreach ($this->countries(array_values(array_diff($this->codes($this->general->dealer_extra_countries), array_keys($places))), $locale) as $country) {
            $places[$country['code']] = $country + ['zone' => null, 'currency_code' => null];
        }

        if ($places === []) {
            return null;
        }

        $homePlace = $places[$home] ?? null;
        unset($places[$home]);
        $featured = [];

        foreach ($this->codes($this->general->dealer_featured_countries) as $code) {
            if (isset($places[$code])) {
                $featured[] = $places[$code];
                unset($places[$code]);
            }
        }

        $provinces = $homePlace === null ? [] : $this->provinces($home);

        return [
            'home' => $homePlace,
            'provinces' => $provinces,
            'featured' => $featured,
            'others' => array_values($places),
            'facts' => [
                '{dealer_province_count}' => (string) count($provinces),
                '{dealer_europe_count}' => (string) (count($featured) + count($places)),
                '{dealer_country_count}' => (string) (count($featured) + count($places) + ($homePlace === null ? 0 : 1)),
            ],
        ];
    }

    /**
     * The board's figures for a text that quotes them (LiveFacts::DEALER_TOKENS).
     *
     * @return array<string, string>
     */
    public function facts(string $locale): array
    {
        return $this->network($locale)['facts'] ?? [];
    }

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
            // ICU's name, unless the language file spells it the way the language's own guide does (tr: Lihtenştayn, TDK).
            $key = 'store.corporate.dealer.country_names.'.$code;
            $names[$code] = Lang::has($key, $locale, false) ? (string) __($key, [], $locale) : (Locale::getDisplayRegion('-'.$code, $locale) ?: $code);
        }

        $countries = [];

        foreach ($this->text->sortLabels($names, $locale) as $code => $name) {
            $countries[] = ['code' => (string) $code, 'name' => $name];
        }

        return $countries;
    }

    /**
     * The home country's active provinces in plate-code order, the code two digits wide (01 … 81).
     *
     * @return list<Plate>
     */
    private function provinces(string $country): array
    {
        return array_values(Province::query()->where('country_code', $country)->where('is_active', true)->orderBy('official_code')->get(['official_code', 'name'])
            ->map(static fn (Province $province): array => ['code' => str_pad((string) $province->official_code, 2, '0', STR_PAD_LEFT), 'name' => (string) $province->name])
            ->all());
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return list<string>
     */
    private function codes(array $values): array
    {
        return array_values(array_unique(array_filter(array_map(static fn (mixed $value): string => is_string($value) ? strtoupper(trim($value)) : '', $values), static fn (string $code): bool => preg_match('/^[A-Z]{2}$/', $code) === 1)));
    }
}
