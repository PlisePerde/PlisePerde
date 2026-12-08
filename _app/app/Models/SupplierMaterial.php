<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A supplier's purchase price for one material: unit_price_minor is the price of price_unit_qty units (SIP-09).
 *
 * @property int $id
 * @property int $supplier_id
 * @property int $material_id
 * @property int $unit_price_minor
 * @property int $price_unit_qty
 * @property string $currency_code
 * @property bool $is_preferred
 */
#[Fillable(['supplier_id', 'material_id', 'supplier_sku', 'unit_price_minor', 'price_unit_qty', 'currency_code', 'lead_days', 'min_order_qty', 'pack_qty', 'is_preferred'])]
final class SupplierMaterial extends Model
{
    protected function casts(): array
    {
        return ['is_preferred' => 'boolean'];
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
