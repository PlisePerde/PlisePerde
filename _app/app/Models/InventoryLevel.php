<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Written only by InventoryLedger (SIP-03).
 *
 * @property int $id
 * @property int $material_id
 * @property int $on_hand_qty
 * @property int $reserved_qty
 * @property int $version
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['material_id', 'on_hand_qty', 'reserved_qty', 'version'])]
final class InventoryLevel extends Model
{
    public function available(): int
    {
        return $this->on_hand_qty - $this->reserved_qty;
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
