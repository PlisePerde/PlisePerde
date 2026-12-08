<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\AddressData;
use App\Enums\CustomerType;

/**
 * Builds the invoice address of a checkout from the page's fields. Null means "same as delivery, individual": the order then copies
 * the delivery address as the invoice address.
 */
final readonly class BillingAddressFactory
{
    public function __construct(private DeliveryAddressFactory $places) {}

    /**
     * @param  array<string, mixed>  $fields  the page's checkout fields, keyed by property name
     */
    public function make(string $country, bool $domestic, array $fields): ?AddressData
    {
        $corporate = $fields['billingType'] === CustomerType::Corporate->value;
        $same = (bool) $fields['billingSame'];

        if ($same && ! $corporate) {
            return null;
        }

        return new AddressData(
            $country,
            $this->place('provinces', $domestic, $same, $fields['billingProvinceId'], $fields['billingProvince'], $fields['provinceId'], $fields['foreignProvince']),
            $this->place('districts', $domestic, $same, $fields['billingDistrictId'], $fields['billingDistrict'], $fields['districtId'], $fields['foreignDistrict']),
            $same ? $fields['addressLine'] : $fields['billingAddressLine'],
            $fields['firstName'],
            $fields['lastName'],
            companyName: $corporate ? $fields['billingCompany'] : null,
            taxOffice: $corporate && $fields['billingTaxOffice'] !== '' ? $fields['billingTaxOffice'] : null,
            taxNumber: $corporate ? $fields['billingTaxNumber'] : null,
            postalCode: $this->optional($same ? $fields['postalCode'] : $fields['billingPostalCode']),
            phone: $this->optional($fields['phone']),
        );
    }

    /**
     * The province or district name printed on the invoice: the delivery place when the addresses are the same, otherwise the listed
     * place (home country) or the typed one (abroad).
     */
    private function place(string $table, bool $domestic, bool $same, string $billingId, string $billingText, string $deliveryId, string $deliveryText): string
    {
        $id = $same ? $deliveryId : $billingId;

        if ($domestic) {
            return $this->places->placeName($table, $id);
        }

        return $same ? $deliveryText : $billingText;
    }

    private function optional(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
