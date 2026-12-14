<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\CustomerAddress;
use App\Models\User;
use App\Models\Zone;
use App\Settings\RegionSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Picks the zone a visitor sees prices in before the delivery address is known (BLG-06, BLG-07, ADR-0014, ADR-0806): the region the
 * visitor chose comes first, then the sources of `regions.detection_order` in their order (the language of the page among them),
 * then the default country. The
 * answer is always an active zone; the IP address is never stored or logged (BLG-08), only the country the CDN already
 * put in its header is read.
 */
final readonly class RegionEstimator
{
    /** What `regions.detection_order` may name; "manual" stands for the visitor's own choice, which always comes first. */
    public const array SOURCES = [self::SOURCE_LOCALE, self::SOURCE_SAVED_ADDRESS, self::SOURCE_IP_COUNTRY, 'manual'];

    public const string SOURCE_LOCALE = 'locale';

    public const string SOURCE_SAVED_ADDRESS = 'saved_address';

    public const string SOURCE_IP_COUNTRY = 'ip_country';

    public function __construct(private RegionSettings $settings, private Request $request, private CountryZones $countryZones, private IpCountry $ipCountry) {}

    public function zone(): ?Zone
    {
        $country = $this->country();

        return $this->countryZones->activeZoneOf($country ?? $this->settings->default_country);
    }

    /**
     * The country that decides the zone: the visitor's own choice, else the first detection source of
     * `regions.detection_order` whose country is sold to; null when only the default country applies.
     */
    public function country(): ?string
    {
        $chosen = $this->chosenCountry();

        if ($chosen !== null && $this->countryZones->activeZoneOf($chosen) instanceof Zone) {
            return $chosen;
        }

        foreach ($this->settings->detection_order as $source) {
            $country = match ($source) {
                self::SOURCE_LOCALE => $this->localeCountry(),
                self::SOURCE_SAVED_ADDRESS => $this->savedAddressCountry(),
                self::SOURCE_IP_COUNTRY => $this->settings->region_estimation_enabled ? $this->ipCountry->of($this->request) : null,
                default => null,
            };

            if ($country !== null && $this->countryZones->activeZoneOf($country) instanceof Zone) {
                return $country;
            }
        }

        return null;
    }

    /**
     * The country the visitor picked in the region selector; kept in the mandatory `region` cookie for thirty days (BLG-07).
     */
    public function chosenCountry(): ?string
    {
        $value = $this->request->cookie(config()->string('regions.cookie'));

        return is_string($value) && preg_match('/^[A-Z]{2}$/', $value) === 1 ? $value : null;
    }

    /**
     * The country the language of the page starts with (`regions.locale_countries`), so English shows dollars and German euros until the
     * visitor or the delivery address says otherwise (ADR-0806).
     */
    private function localeCountry(): ?string
    {
        $country = $this->settings->locale_countries[app()->getLocale()] ?? null;

        return is_string($country) && preg_match('/^[A-Z]{2}$/', $country) === 1 ? $country : null;
    }

    private function savedAddressCountry(): ?string
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        $country = CustomerAddress::query()->where('user_id', $user->id)->whereNotNull('default_shipping_key')->value('country_code');

        return is_string($country) ? $country : null;
    }
}
