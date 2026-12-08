<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Rules\PlainText;
use App\Rules\PostalCode;
use Illuminate\Validation\Rule;

/**
 * Validation rules of the checkout's contact and delivery fields; the delivery place is a listed province and district at home and
 * typed text abroad.
 */
final class DeliveryFieldRules
{
    /** A name or an address shorter than this cannot be written on a parcel label. */
    private const int MIN_NAME_LENGTH = 2;

    private const int MIN_ADDRESS_LENGTH = 5;

    /**
     * @return array<string, list<mixed>>
     */
    public function for(bool $domestic, string $provinceId, int $noteMaxLength, string $countryCode): array
    {
        return [
            'firstName' => ['required', 'string', 'min:'.self::MIN_NAME_LENGTH, 'max:100', new PlainText],
            'lastName' => ['required', 'string', 'min:'.self::MIN_NAME_LENGTH, 'max:100', new PlainText],
            'email' => ['required', 'email:rfc', 'max:254'],
            'phone' => ['required', 'string', 'max:16'],
            'provinceId' => $domestic ? ['required', Rule::exists('provinces', 'id')->where('is_active', true)] : ['nullable'],
            'districtId' => $domestic ? ['required', Rule::exists('districts', 'id')->where('is_active', true)->where('province_id', (int) $provinceId)] : ['nullable'],
            'foreignProvince' => $domestic ? ['nullable'] : ['required', 'string', 'max:100'],
            'foreignDistrict' => $domestic ? ['nullable'] : ['required', 'string', 'max:100'],
            'neighbourhood' => ['nullable', 'string', 'max:100', new PlainText],
            'addressLine' => ['required', 'string', 'min:'.self::MIN_ADDRESS_LENGTH, 'max:255', new PlainText],
            'postalCode' => ['nullable', 'string', 'max:16', new PostalCode($countryCode)],
            'directions' => ['nullable', 'string', 'max:500', new PlainText],
            'note' => ['nullable', 'string', 'max:'.$noteMaxLength, new PlainText],
        ];
    }
}
