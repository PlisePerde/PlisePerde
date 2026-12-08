<?php

declare(strict_types=1);

namespace App\Services\Cache\PageCache;

use App\Services\Pricing\PriceDisplay;
use App\Services\Regions\CountryZones;
use App\Services\Regions\RegionChoices;

/**
 * The zone part of a page key (CRW-16, ONB-05): the zone the visitor sees prices in, resolved the same way the page itself resolves it
 * (region cookie, CDN country, default country). While the region selector is on the page, the country it shows as selected is part of
 * the markup too, so it is added; a made-up country in the cookie falls back to "-" and cannot multiply the entries.
 */
final readonly class PageCacheRegion
{
    private const string NO_ZONE = 'none';

    private const string NO_SELECTION = '-';

    public function __construct(private PriceDisplay $display, private RegionChoices $choices, private CountryZones $countryZones) {}

    public function part(): string
    {
        $zone = $this->display->zone()->code_key ?? self::NO_ZONE;

        if ($this->choices->options() === []) {
            return $zone;
        }

        $selected = $this->choices->current();

        return $zone.':'.($selected !== null && in_array($selected, $this->countryZones->sellableCountries(), true) ? $selected : self::NO_SELECTION);
    }
}
