<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An upsell / cross-sell offer (docs/03-domain/campaigns.md KMP-40…45).
 *
 * @property int $id
 * @property string $public_id
 * @property string $kind
 * @property string $placement
 * @property int|null $trigger_product_id
 * @property int|null $trigger_category_id
 * @property int $offer_product_id
 * @property int|null $discount_bp
 * @property int|null $zone_id
 * @property int|null $customer_group_id
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['kind', 'placement', 'trigger_product_id', 'trigger_category_id', 'offer_product_id', 'discount_bp', 'zone_id', 'starts_at', 'ends_at', 'is_active', 'sort_order', 'customer_group_id'])]
final class Offer extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }
}
