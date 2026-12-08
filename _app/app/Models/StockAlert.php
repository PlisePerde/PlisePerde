<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $material_id
 * @property string $level
 * @property string $status
 * @property Carbon $opened_at
 * @property Carbon|null $seen_at
 * @property int|null $seen_by_user_id
 */
#[Fillable(['material_id', 'level', 'on_hand_qty_at_open', 'available_qty_at_open', 'status', 'active_key', 'opened_at', 'seen_at', 'seen_by_user_id', 'resolved_at'])]
final class StockAlert extends Model
{
    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'seen_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
