<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MaterialShortageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A material line an order could not be served from stock (backorder, STK-34); served oldest first once stock arrives.
 *
 * @property int $id
 * @property int $order_id
 * @property int $order_item_id
 * @property int $material_id
 * @property int $quantity
 * @property int $lead_days
 * @property Carbon $expected_date
 * @property MaterialShortageStatus $status
 * @property Carbon|null $covered_at
 * @property int|null $purchase_order_item_id
 */
#[Fillable(['order_id', 'order_item_id', 'material_id', 'quantity', 'lead_days', 'expected_date', 'status', 'covered_at', 'purchase_order_item_id'])]
final class MaterialShortage extends Model
{
    protected function casts(): array
    {
        return ['status' => MaterialShortageStatus::class, 'expected_date' => 'date', 'covered_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
