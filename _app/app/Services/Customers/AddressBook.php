<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\CustomerType;
use App\Exceptions\Customers\AddressException;
use App\Models\CustomerAddress;
use App\Models\District;
use App\Models\User;
use App\Services\Identity\NationalId;
use App\Settings\RegionSettings;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of a member's address book (SCU-01, SCU-02). The owner always comes from the signed-in user, never from
 * the form; the district is re-checked against its province on the server (the composite foreign key is the last defence).
 */
final readonly class AddressBook
{
    public function __construct(private RegionSettings $regions, private AddressFormats $formats) {}

    /**
     * @param  array<string, mixed>  $data  already normalized form data (phone in E.164, tax number digits only)
     */
    public function save(User $user, array $data, ?CustomerAddress $address = null): CustomerAddress
    {
        if ($address instanceof CustomerAddress) {
            $this->assertOwned($user, $address);
        }

        $country = (string) ($data['country_code'] ?? $this->regions->default_country);

        if (! array_key_exists($country, $this->formats->countries())) {
            throw AddressException::countryNotSold();
        }

        $home = $this->formats->isHome($country);

        if ($home) {
            $this->assertDistrictInProvince((int) $data['province_id'], (int) $data['district_id']);
        } else {
            $this->assertForeignPlace($country, $data);
        }

        // The edit form only ever shows the masked number; sending it back unchanged keeps the stored one, an empty box removes it.
        $stored = $address instanceof CustomerAddress ? $address->national_id : null;
        $nationalId = $stored !== null && ($data['national_id'] ?? null) === NationalId::mask($stored) ? $stored : NationalId::normalize($data['national_id'] ?? null);

        if ($nationalId !== '' && ! NationalId::isValid($nationalId)) {
            throw AddressException::nationalIdInvalid();
        }

        $corporate = ($data['customer_type'] ?? CustomerType::Individual->value) === CustomerType::Corporate->value;

        $values = [
            'label' => $this->nullable($data['label'] ?? null),
            'customer_type' => CustomerType::fromCorporate($corporate)->value,
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'company_name' => $corporate ? trim((string) $data['company_name']) : null,
            'tax_office' => $corporate ? trim((string) $data['tax_office']) : null,
            'tax_number' => $corporate ? (string) $data['tax_number'] : null,
            // Optional for both kinds; the model's encrypted cast keeps it unreadable at rest (CK-006, KVKK).
            'national_id' => $nationalId === '' ? null : $nationalId,
            'phone' => (string) $data['phone'],
            // At home the place is a listed province and district (SPT-23); abroad it is typed text in the country's own shape (MUS-76).
            'country_code' => $country,
            'province_id' => $home ? (int) $data['province_id'] : null,
            'district_id' => $home ? (int) $data['district_id'] : null,
            'neighbourhood_name' => $home ? $this->nullable($data['neighbourhood_name'] ?? null) : null,
            'region_text' => $home ? null : $this->nullable($data['region_text'] ?? null),
            'city_text' => $home ? null : $this->nullable($data['city_text'] ?? null),
            'address_line1' => trim((string) $data['address_line1']),
            'address_line2' => $this->nullable($data['address_line2'] ?? null),
            'postal_code' => $this->nullable($data['postal_code'] ?? null),
            'directions' => $this->nullable($data['directions'] ?? null),
        ];

        if ($address instanceof CustomerAddress) {
            $address->update($values);

            return $address;
        }

        $limit = config()->integer('customers.max_addresses');

        // The user row is locked so that two simultaneous requests cannot both pass the limit check.
        return DB::transaction(function () use ($user, $values, $limit): CustomerAddress {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $count = CustomerAddress::query()->where('user_id', $user->id)->count();

            if ($count >= $limit) {
                throw AddressException::limitReached($limit);
            }

            // The first address a member saves is both the delivery and the billing default; later ones are chosen by hand.
            $defaults = $count === 0 ? ['default_shipping_key' => $user->id.':shipping', 'default_billing_key' => $user->id.':billing'] : [];

            return CustomerAddress::query()->create($values + ['user_id' => $user->id] + $defaults);
        });
    }

    /**
     * Makes the address the user's only default of the kind; the previous default loses its key in the same transaction.
     */
    public function setDefault(User $user, CustomerAddress $address, string $kind): void
    {
        $this->assertOwned($user, $address);
        $column = $kind === 'billing' ? 'default_billing_key' : 'default_shipping_key';

        DB::transaction(function () use ($user, $address, $column, $kind): void {
            CustomerAddress::query()->where('user_id', $user->id)->whereNotNull($column)->update([$column => null]);
            CustomerAddress::query()->whereKey($address->id)->update([$column => $user->id.':'.$kind]);
        });

        $address->refresh();
    }

    public function delete(User $user, CustomerAddress $address): void
    {
        $this->assertOwned($user, $address);
        $address->delete();
    }

    private function assertOwned(User $user, CustomerAddress $address): void
    {
        if ($address->user_id !== $user->id) {
            throw AddressException::notOwned();
        }
    }

    private function assertDistrictInProvince(int $provinceId, int $districtId): void
    {
        $matches = District::query()->whereKey($districtId)->where('province_id', $provinceId)->where('is_active', true)->exists();

        if (! $matches) {
            throw AddressException::districtOutsideProvince();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertForeignPlace(string $country, array $data): void
    {
        $city = trim((string) ($data['city_text'] ?? ''));
        $postal = trim((string) ($data['postal_code'] ?? ''));
        $region = trim((string) ($data['region_text'] ?? ''));

        if ($city === '' || ($this->formats->regionRequired($country) && $region === '') || preg_match($this->formats->postalCodePattern($country), $postal) !== 1) {
            throw AddressException::foreignPlaceIncomplete();
        }
    }

    private function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
