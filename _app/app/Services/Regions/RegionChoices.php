<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Zone;
use App\Services\Cache\RequestMemo;
use App\Services\Localization\TurkishText;
use Illuminate\Database\Eloquent\Collection;
use Locale;

/**
 * What the region selector offers (BLG-07): every country of every active zone, named in the page language. With only one country to
 * choose from there is nothing to choose, so the selector does not appear at all (T-2.4.04).
 */
final readonly class RegionChoices
{
    public function __construct(private CountryZones $countryZones, private RegionEstimator $estimator, private RequestMemo $memo, private ZoneCountryCodes $countryCodes) {}

    /**
     * The header selector: empty while the shop sells in a single zone.
     *
     * @return array<string, string> country code => name
     */
    public function options(): array
    {
        // The header and the footer both ask; the zones are read once per request.
        return $this->activeZones()->count() < 2 ? [] : $this->countries();
    }

    /**
     * The active zones in display order, each with `currency_symbol` and `country_codes` (comma separated), read in one query per request:
     * the region selector and the currency menu in the header both need them.
     *
     * @return Collection<int, Zone>
     */
    public function activeZones(): Collection
    {
        /** @var Collection<int, Zone> */
        return $this->memo->remember('regions:active-zones', static fn (): Collection => Zone::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->selectRaw('zones.*, (select symbol from currencies where currencies.code = zones.currency_code) as currency_symbol, (select group_concat(country_code) from zone_countries where zone_countries.zone_id = zones.id) as country_codes')
            ->get());
    }

    /**
     * Every sellable country named in the page language; empty while there is only one country to choose from.
     *
     * @return array<string, string> country code => name
     */
    public function countries(): array
    {
        $codes = $this->countryZones->sellableCountries();

        if (count($codes) < 2) {
            return [];
        }

        $names = [];

        foreach ($codes as $code) {
            $names[$code] = Locale::getDisplayRegion('-'.$code, app()->getLocale()) ?: $code;
        }

        return app(TurkishText::class)->sortLabels($names, app()->getLocale());
    }

    /**
     * The country rows of the language, currency and country menu (spec 099): every sellable country in the page language, the
     * selected one marked; empty while there is only one country to choose from.
     *
     * @return list<array{code: string, name: string, current: bool}>
     */
    public function rows(): array
    {
        $current = $this->current();
        $rows = [];

        foreach ($this->options() as $code => $name) {
            $rows[] = ['code' => (string) $code, 'name' => $name, 'current' => $code === $current];
        }

        return $rows;
    }

    /**
     * The short list the menu shows before "show all": the selected country first, then the configured countries the shop sells to.
     *
     * @return list<array{code: string, name: string, current: bool}>
     */
    public function featured(): array
    {
        $rows = array_column($this->rows(), null, 'code');
        $codes = array_values(array_unique(array_filter([$this->current(), ...config()->array('store.locale_menu.countries')], is_string(...))));

        return array_values(array_filter(array_map(static fn (string $code): ?array => $rows[$code] ?? null, $codes)));
    }

    /**
     * The country shown as selected: the visitor's choice, else the detected country, else the first country of the zone prices
     * are shown in.
     */
    public function current(): ?string
    {
        $chosen = $this->estimator->chosenCountry();

        $chosen ??= $this->estimator->country();

        if ($chosen !== null) {
            return $chosen;
        }

        $zone = $this->estimator->zone();

        return $zone instanceof Zone ? ($this->countryCodes->of($zone->id)[0] ?? null) : null;
    }
}
