<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved address in a member's address book; orders copy it into order_addresses and never point here (SCU-01).
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string|null $label
 * @property string $customer_type
 * @property string $first_name
 * @property string $last_name
 * @property string|null $company_name
 * @property string|null $tax_office
 * @property string|null $tax_number
 * @property string|null $national_id the T.C. identity number (11 digits), encrypted at rest; show it only through NationalId::mask() (CK-006)
 * @property string $phone
 * @property string $country_code
 * @property int|null $province_id
 * @property int|null $district_id
 * @property string|null $neighbourhood_name
 * @property string|null $region_text
 * @property string|null $city_text
 * @property string $address_line1
 * @property string|null $address_line2
 * @property string|null $postal_code
 * @property string|null $directions
 * @property string|null $default_shipping_key
 * @property string|null $default_billing_key
 */
#[Fillable(['public_id', 'user_id', 'label', 'customer_type', 'first_name', 'last_name', 'company_name', 'tax_office', 'tax_number', 'national_id', 'phone', 'country_code', 'province_id', 'district_id', 'neighbourhood_name', 'region_text', 'city_text', 'address_line1', 'address_line2', 'postal_code', 'directions', 'default_shipping_key', 'default_billing_key'])]
final class CustomerAddress extends Model
{
    use HasPublicId;

    #[\Override]
    protected $table = 'customer_addresses';

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return ['national_id' => 'encrypted'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function isDefaultShipping(): bool
    {
        return $this->default_shipping_key !== null;
    }

    public function isDefaultBilling(): bool
    {
        return $this->default_billing_key !== null;
    }

    public static function defaultShippingOf(int $userId): ?self
    {
        return self::query()->where('user_id', $userId)->whereNotNull('default_shipping_key')->first();
    }

    /**
     * @return Collection<int, self> a member's addresses, the default delivery address first, then the newest
     */
    public static function bookOf(int $userId): Collection
    {
        return self::query()->where('user_id', $userId)->orderByRaw('default_shipping_key IS NULL')->orderByDesc('id')->get();
    }

    /**
     * One address only when it belongs to the member.
     */
    public static function ownedBy(int $userId, string $publicId): ?self
    {
        return self::query()->where('user_id', $userId)->where('public_id', $publicId)->first();
    }
}
