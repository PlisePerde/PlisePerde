<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\CustomerAddress;
use App\Models\Zone;
use App\Models\ZoneCountry;

/**
 * The zone an order to a country is priced and delivered by (BLG-11, BLG-11b). An active zone serves everybody. A zone that was
 * switched off takes no new buyers, but a member who keeps a saved address in one of its countries may still order there, by the
 * rules the zone still holds. A country that belongs to no zone is never served.
 */
final readonly class DeliveryZones
{
    public function __construct(private CountryZones $countryZones) {}

    public function forBuyer(string $countryCode, ?int $userId): ?Zone
    {
        return $this->countryZones->activeZoneOf($countryCode) ?? $this->closedZoneOf($countryCode, $userId);
    }

    /**
     * The zone of a country the buyer reaches only through a saved address; null when the country is on sale or not theirs to use.
     */
    public function closedZoneOf(string $countryCode, ?int $userId): ?Zone
    {
        if ($userId === null || $this->countryZones->activeZoneOf($countryCode) instanceof Zone || ! CustomerAddress::query()->where('user_id', $userId)->where('country_code', $countryCode)->exists()) {
            return null;
        }

        return Zone::query()->whereIn('id', ZoneCountry::query()->where('country_code', $countryCode)->select('zone_id'))->first();
    }
}
