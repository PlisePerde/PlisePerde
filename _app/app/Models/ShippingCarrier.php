<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shipping carrier (docs/04-database/schema/shipping.md SKR-01). The five carriers are seeded; admins edit and activate them.
 *
 * @property int $id
 * @property string $code_key
 * @property string $name
 * @property bool $is_active
 * @property int|null $desi_divisor
 * @property int|null $max_length_mm
 * @property int|null $max_weight_g
 * @property string $rounding
 * @property bool $supports_cod
 * @property string $tracking_method
 * @property string|null $tracking_url_template
 * @property int $sort_order
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['name', 'is_active', 'desi_divisor', 'max_length_mm', 'max_weight_g', 'rounding', 'supports_cod', 'tracking_method', 'tracking_url_template', 'sort_order'])]
final class ShippingCarrier extends Model
{
    /** The shop's own vehicle: no price table, its fee is the oversize setting (KRG-13). */
    public const string CUSTOM_CODE = 'custom';

    public function getRouteKeyName(): string
    {
        return 'code_key';
    }

    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'shipping_carriers';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'supports_cod' => 'boolean'];
    }

    /**
     * @return HasMany<ShippingCarrierZone, $this>
     */
    public function zones(): HasMany
    {
        return $this->hasMany(ShippingCarrierZone::class, 'carrier_id');
    }

    /**
     * @return HasMany<ShippingRate, $this>
     */
    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class, 'carrier_id');
    }
}
