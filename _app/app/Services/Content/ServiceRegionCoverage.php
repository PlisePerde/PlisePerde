<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Province;
use App\Models\ServiceRegion;
use App\Settings\ServiceSettings;

/**
 * How a service region is served, read from the service settings every time (spec 080): our own teams measure and install in a
 * province of `services.service_provinces` and in its districts that are not in `services.excluded_districts` (HZM-01, HZM-02);
 * everywhere else the order comes by cargo. Nothing is stored on the page, so a change in the settings changes the page's
 * status line and its structured data at once, and a page can never claim a visit the settings do not allow.
 */
final readonly class ServiceRegionCoverage
{
    /** Our own teams visit this region. */
    public const string VISIT = 'visit';

    /** The order is delivered by cargo and installed by the customer. */
    public const string CARGO = 'cargo';

    /** The country page: cargo everywhere, a visit in the covered provinces. */
    public const string MIXED = 'mixed';

    public function __construct(private ServiceSettings $settings) {}

    /**
     * @return self::VISIT|self::CARGO|self::MIXED
     */
    public function modeOf(ServiceRegion $region): string
    {
        if ($region->level === ServiceRegion::LEVEL_COUNTRY) {
            return self::MIXED;
        }

        return $this->visits($region) ? self::VISIT : self::CARGO;
    }

    public function visits(ServiceRegion $region): bool
    {
        if (! $this->settings->installation_enabled && ! $this->settings->measurement_enabled) {
            return false;
        }

        $province = $region->province;

        if ($province === null || ! $province->is_active || ! in_array($province->official_code, $this->provinceCodes(), true)) {
            return false;
        }

        $district = $region->district;

        return $district === null || ! in_array((string) $district->official_code, array_map(strval(...), $this->settings->excluded_districts), true);
    }

    /**
     * The plate codes (two digits, as the province table keeps them) of the provinces our own teams visit.
     *
     * @return list<string>
     */
    public function provinceCodes(): array
    {
        return Province::officialCodes($this->settings->service_provinces);
    }
}
