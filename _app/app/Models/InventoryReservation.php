<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int $order_item_id
 * @property int $inventory_level_id
 * @property int $quantity
 * @property int $consumed_qty
 * @property int $released_qty
 * @property Carbon $expires_at
 * @property Carbon|null $allocated_at
 * @property Carbon|null $closed_at
 */
#[Fillable(['order_id', 'order_item_id', 'inventory_level_id', 'quantity', 'consumed_qty', 'released_qty', 'expires_at', 'allocated_at', 'closed_at'])]
final class InventoryReservation extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'allocated_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function remaining(): int
    {
        return $this->quantity - $this->consumed_qty - $this->released_qty;
    }
}
