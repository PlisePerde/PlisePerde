<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\RecordsAudit;
use App\Models\Contracts\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer group (docs/03-domain/b2b.md B2B-01…05): a stable code, the dealer flag.
 *
 * @property int $id
 * @property string $public_id
 * @property string $code_key
 * @property string $name
 * @property bool $is_dealer_group
 * @property bool $is_active
 * @property int|null $dealer_key
 */
#[Fillable(['code_key', 'name', 'is_dealer_group', 'is_active', 'dealer_key'])]
final class CustomerGroup extends Model implements Translatable
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'customers';

    /** @use HasTranslations<CustomerGroupTranslation> */
    use HasTranslations;

    /**
     * The group's name in a language, falling back to the staff name when none was written (B2B-01).
     */
    public function displayName(string $locale): string
    {
        $translated = $this->translated('name', $locale);

        return is_string($translated) && $translated !== '' ? $translated : $this->name;
    }

    protected function translationModel(): string
    {
        return CustomerGroupTranslation::class;
    }

    protected function casts(): array
    {
        return ['is_dealer_group' => 'boolean', 'is_active' => 'boolean'];
    }

    /**
     * @return HasMany<CustomerGroupDiscount, $this>
     */
    public function discounts(): HasMany
    {
        return $this->hasMany(CustomerGroupDiscount::class);
    }

    /**
     * @return HasMany<CustomerGroupPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(CustomerGroupPrice::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
