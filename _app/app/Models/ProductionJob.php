<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductionJobStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int $order_item_id
 * @property int|null $bill_of_materials_id
 * @property ProductionJobStatus $status
 * @property bool $is_priority
 * @property bool $needs_replanning
 * @property Carbon|null $scheduled_date
 * @property array<string, mixed> $cut_sheet_snapshot
 */
#[Fillable(['order_id', 'order_item_id', 'bill_of_materials_id', 'status', 'scheduled_date', 'capacity_units', 'capacity_area_mm2', 'cut_sheet_snapshot', 'started_at', 'completed_at', 'cancelled_at', 'version', 'is_priority', 'needs_replanning'])]
final class ProductionJob extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['status' => ProductionJobStatus::class, 'is_priority' => 'boolean', 'needs_replanning' => 'boolean', 'cut_sheet_snapshot' => 'array', 'scheduled_date' => 'date:Y-m-d', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }
}
