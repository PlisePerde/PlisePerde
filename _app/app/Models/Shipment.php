<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property string $status
 * @property string $method
 * @property string|null $carrier_code
 * @property string|null $tracking_number
 * @property int|null $weight_g
 * @property Carbon|null $shipped_at
 * @property Carbon $created_at
 */
#[Fillable(['order_id', 'status', 'method', 'carrier_code', 'tracking_number', 'dispatch_key', 'length_mm', 'width_mm', 'height_mm', 'weight_g', 'volumetric_divisor', 'desi_milli', 'shipping_cost_minor', 'label_media_id', 'shipped_at', 'delivered_at', 'tracking_event_key', 'tracking_event_at', 'stale_alerted_at'])]
final class Shipment extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['shipped_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    public static function findByPublicId(string $publicId): ?self
    {
        return self::query()->where('public_id', $publicId)->first();
    }
}
