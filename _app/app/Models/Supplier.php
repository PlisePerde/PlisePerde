<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $currency_code
 * @property bool $is_active
 * @property string|null $tax_office
 * @property string|null $email
 * @property string|null $tax_number
 */
#[Fillable(['name', 'tax_number', 'tax_office', 'contact_name', 'email', 'phone', 'payment_terms', 'default_lead_days', 'currency_code', 'is_active', 'notes'])]
final class Supplier extends Model
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'purchasing';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return HasMany<SupplierMaterial, $this>
     */
    public function materialPrices(): HasMany
    {
        return $this->hasMany(SupplierMaterial::class);
    }
}
