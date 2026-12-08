<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Enums\CustomerType;
use App\Rules\PostalCode;
use App\Rules\TurkishTaxNumber;
use Illuminate\Validation\Rule;

/**
 * Validation of the invoice details typed at checkout (SPT-20). The invoice address is in the delivery country: inside Turkey the
 * place comes from the province and district lists and a company needs a tax office and a 10-digit Turkish tax number; abroad the
 * place is free text, the tax office is optional and the tax number is the company's own VAT or tax identifier.
 */
final readonly class BillingRules
{
    public const string DOMESTIC_TAX_NUMBER = '/^[0-9]{10}$/';

    /** A domestic tax identity: the 10 digit tax number of a company or the 11 digit national identity number of a sole trader. */
    public const string DOMESTIC_TAX_IDENTITY = '/^[0-9]{10,11}$/';

    public const string FOREIGN_TAX_NUMBER = '/^[\p{L}\p{N}][\p{L}\p{N} .\/-]{2,31}$/u';

    /**
     * @return array<string, list<mixed>>
     */
    public function for(bool $domestic, bool $sameAsDelivery, bool $corporate, string $provinceId, string $countryCode): array
    {
        $own = ! $sameAsDelivery;

        return [
            'billingType' => ['required', Rule::enum(CustomerType::class)],
            'billingCompany' => $corporate ? ['required', 'string', 'max:200'] : ['nullable'],
            'billingTaxOffice' => $corporate ? [$domestic ? 'required' : 'nullable', 'string', 'max:100'] : ['nullable'],
            'billingTaxNumber' => $corporate ? ['required', 'regex:'.($domestic ? self::DOMESTIC_TAX_NUMBER : self::FOREIGN_TAX_NUMBER), ...($domestic ? [new TurkishTaxNumber] : [])] : ['nullable'],
            'billingProvinceId' => $own && $domestic ? ['required', Rule::exists('provinces', 'id')->where('is_active', true)] : ['nullable'],
            'billingDistrictId' => $own && $domestic ? ['required', Rule::exists('districts', 'id')->where('is_active', true)->where('province_id', (int) $provinceId)] : ['nullable'],
            'billingProvince' => $own && ! $domestic ? ['required', 'string', 'max:100'] : ['nullable'],
            'billingDistrict' => $own && ! $domestic ? ['required', 'string', 'max:100'] : ['nullable'],
            'billingAddressLine' => $own ? ['required', 'string', 'max:255'] : ['nullable'],
            'billingPostalCode' => ['nullable', 'string', 'max:16', ...($own ? [new PostalCode($countryCode)] : [])],
        ];
    }
}
