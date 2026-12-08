<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\ZoneCountry;
use App\Services\Cache\RequestMemo;

/**
 * The countries of a zone, ordered by code and read once per request: a product page asks for them from several places.
 */
final readonly class ZoneCountryCodes
{
    public function __construct(private RequestMemo $memo) {}

    /**
     * @return list<string>
     */
    public function of(int $zoneId): array
    {
        return $this->memo->remember('zone:countries:'.$zoneId, static fn (): array => array_values(ZoneCountry::query()
            ->where('zone_id', $zoneId)->orderBy('country_code')->get(['country_code'])->map(static fn (ZoneCountry $row): string => (string) $row->country_code)->all()));
    }
}
