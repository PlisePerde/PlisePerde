<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Whether a carrier serves a zone, and its transit time in business days (KRG-20).
 *
 * @property int $id
 * @property int $carrier_id
 * @property int $zone_id
 * @property bool $is_active
 * @property int $transit_min_days
 * @property int $transit_max_days
 */
#[Fillable(['carrier_id', 'zone_id', 'is_active', 'transit_min_days', 'transit_max_days'])]
final class ShippingCarrierZone extends Model
{
    #[\Override]
    protected $table = 'shipping_carrier_zones';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<ShippingCarrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(ShippingCarrier::class, 'carrier_id');
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
