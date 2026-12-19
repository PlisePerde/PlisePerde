<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Zone;
use App\Models\ZoneCountry;
use App\Services\Cache\RequestMemo;
use App\Settings\RegionSettings;
use Illuminate\Container\Attributes\Singleton;

/**
 * Which selling zone a country belongs to; a country belongs to exactly one zone (BLG-03) and only active zones sell (BLG-11).
 */
#[Singleton]
final class CountryZones
{
    /** @var array<string, Zone|null> zones looked up during this request; the container keeps one instance per request */
    private array $memo = [];

    /**
     * The zone of the shop's home country (`regions.default_country`): where prices are shown and carts start when nothing narrows it down.
     */
    public function home(): ?Zone
    {
        return $this->activeZoneOf(app(RegionSettings::class)->default_country);
    }

    public function activeZoneOf(string $countryCode): ?Zone
    {
        return $this->remember('country:'.$countryCode, static fn (): ?Zone => Zone::query()->where('is_active', true)->whereIn('id', ZoneCountry::query()->where('country_code', $countryCode)->select('zone_id'))->first());
    }

    /**
     * @param  callable(): ?Zone  $lookup
     */
    private function remember(string $key, callable $lookup): ?Zone
    {
        if (! array_key_exists($key, $this->memo)) {
            $this->memo[$key] = $lookup();
        }

        return $this->memo[$key];
    }

    public function flush(): void
    {
        $this->memo = [];
    }

    public function byId(int $id): ?Zone
    {
        return $this->remember('id:'.$id, static fn (): ?Zone => Zone::query()->find($id));
    }

    public function byCodeKey(string $codeKey): ?Zone
    {
        return $this->remember('code:'.$codeKey, static fn (): ?Zone => Zone::query()->where('code_key', $codeKey)->first());
    }

    /**
     * Countries of every active zone, for the region selector.
     *
     * @return list<string>
     */
    public function sellableCountries(): array
    {
        return app(RequestMemo::class)->remember('regions:sellable-countries', static fn (): array => array_values(array_map(strval(...), ZoneCountry::query()
            ->whereIn('zone_id', Zone::query()->where('is_active', true)->select('id'))
            ->orderBy('country_code')->pluck('country_code')->all())));
    }
}
