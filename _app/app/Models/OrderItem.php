<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sale-time copy of a line; never updated after creation (SCO-14).
 *
 * @property string|null $light_transmission_key
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property int $variant_id
 * @property int|null $width_mm
 * @property int|null $height_mm
 * @property list<array<string, mixed>>|null $options_snapshot
 * @property array<string, mixed>|null $production_snapshot
 * @property array<string, mixed> $price_breakdown_snapshot
 * @property string $configuration_hash
 * @property int $quantity
 * @property int $total_minor
 * @property bool $is_withdrawal_exempt
 * @property string|null $room_label
 */
#[Fillable(['room_label', 'order_id', 'line_no', 'item_kind', 'product_id', 'variant_id', 'parent_order_item_id', 'configuration_hash', 'sku_snapshot', 'product_title_snapshot', 'variant_title_snapshot', 'options_snapshot', 'price_breakdown_snapshot', 'pricing_strategy', 'width_mm', 'height_mm', 'billable_area_mm2', 'tax_class_code_snapshot', 'is_withdrawal_exempt', 'unit_price_snapshot_minor', 'price_includes_tax', 'quantity', 'line_subtotal_minor', 'discount_minor', 'net_minor', 'tax_minor', 'total_minor', 'bill_of_materials_id', 'production_snapshot', 'warranty_snapshot', 'light_transmission_key', 'created_at'])]
final class OrderItem extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['options_snapshot' => 'array', 'price_breakdown_snapshot' => 'array', 'production_snapshot' => 'array', 'warranty_snapshot' => 'array'];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
