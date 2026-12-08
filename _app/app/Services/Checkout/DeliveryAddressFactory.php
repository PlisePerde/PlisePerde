<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\AddressData;
use Illuminate\Support\Facades\DB;

/**
 * Builds the delivery address of a checkout from the page's fields; the order stores place names as text (listed at home, typed abroad).
 */
final class DeliveryAddressFactory
{
    /**
     * @param  array<string, mixed>  $fields  the page's checkout fields, keyed by property name
     */
    public function make(string $country, bool $domestic, array $fields, ?string $phone): AddressData
    {
        return new AddressData(
            $country,
            $domestic ? $this->placeName('provinces', $fields['provinceId']) : $fields['foreignProvince'],
            $domestic ? $this->placeName('districts', $fields['districtId']) : $fields['foreignDistrict'],
            $fields['addressLine'],
            $fields['firstName'],
            $fields['lastName'],
            neighbourhoodName: trim((string) ($fields['neighbourhood'] ?? '')) === '' ? null : trim((string) $fields['neighbourhood']),
            postalCode: $fields['postalCode'] === '' ? null : $fields['postalCode'],
            directions: trim((string) ($fields['directions'] ?? '')) === '' ? null : trim((string) $fields['directions']),
            phone: $phone,
        );
    }

    public function placeName(string $table, string $id): string
    {
        return (string) DB::table($table)->where('id', (int) $id)->value('name');
    }
}
