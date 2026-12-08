<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InventoryMovementReason;
use App\Models\Concerns\IsAppendOnly;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append-only ledger row (SIP-04): there is no updated_at and the service never edits or deletes a row.
 *
 * @property int $id
 * @property int $inventory_level_id
 * @property int $material_id
 * @property int|null $material_lot_id
 * @property int|null $reservation_id
 * @property string $operation_key
 * @property InventoryMovementReason $reason
 * @property int $delta_on_hand
 * @property int $delta_reserved
 * @property int|null $actor_user_id
 * @property string|null $note
 * @property Carbon $occurred_at
 */
#[Fillable(['inventory_level_id', 'material_id', 'material_lot_id', 'reservation_id', 'operation_key', 'reason', 'delta_on_hand', 'delta_reserved', 'actor_user_id', 'note', 'occurred_at', 'goods_receipt_item_id', 'production_job_id', 'return_item_id', 'unit_cost_numerator_minor', 'reverses_movement_id'])]
final class InventoryMovement extends Model
{
    use IsAppendOnly;

    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['reason' => InventoryMovementReason::class, 'occurred_at' => 'datetime'];
    }
}
