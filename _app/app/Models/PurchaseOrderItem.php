<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $purchase_order_id
 * @property int $material_id
 * @property int $ordered_qty
 * @property int $received_qty
 * @property int $cancelled_qty
 * @property int $unit_price_minor
 * @property int $line_total_minor
 * @property-read PurchaseOrder $purchaseOrder
 */
#[Fillable(['purchase_order_id', 'line_no', 'material_id', 'ordered_qty', 'received_qty', 'cancelled_qty', 'expected_date', 'unit_price_minor', 'price_unit_qty', 'line_total_minor'])]
final class PurchaseOrderItem extends Model
{
    #[\Override]
    public $timestamps = false;

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
