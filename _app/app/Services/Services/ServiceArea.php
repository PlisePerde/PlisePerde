<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Models\District;
use App\Models\Province;
use App\Settings\ServiceSettings;

/**
 * Whether an address can get a measurement or installation: the province plate code is in `services.service_provinces` and the
 * district is not in `services.excluded_districts` (HZM-01, HZM-02). The check works on reference-data ids, never on typed names (HZM-03).
 */
final readonly class ServiceArea
{
    public function __construct(private ServiceSettings $settings) {}

    public function covers(?int $provinceId, ?int $districtId): bool
    {
        if ($provinceId === null || $districtId === null) {
            return false;
        }

        $province = Province::query()->find($provinceId);
        $district = District::query()->where('province_id', $provinceId)->find($districtId);

        if ($province === null || $district === null || ! $province->is_active || ! $district->is_active) {
            return false;
        }

        return in_array((int) $province->official_code, array_map(intval(...), $this->settings->service_provinces), true)
            && ! in_array((string) $district->official_code, array_map(strval(...), $this->settings->excluded_districts), true);
    }

    /**
     * Resolves the names a checkout address carries back to reference-data ids (names come from the address book or the province
     * and district lists, never free text, so an exact match is expected; anything else is "not covered").
     *
     * @return array{0: int|null, 1: int|null}
     */
    public function idsOf(string $provinceName, string $districtName): array
    {
        $province = Province::query()->where('name', $provinceName)->first();
        $district = $province === null ? null : District::query()->where('province_id', $province->id)->where('name', $districtName)->first();

        return [$province?->id, $district?->id];
    }

    /**
     * @return list<Province> provinces that take appointments, for the form's list and the "outside the area" notice
     */
    public function provinces(): array
    {
        $codes = Province::officialCodes($this->settings->service_provinces);

        return array_values(Province::query()->where('is_active', true)->whereIn('official_code', $codes)->orderBy('name_folded')->get()->all());
    }
}
