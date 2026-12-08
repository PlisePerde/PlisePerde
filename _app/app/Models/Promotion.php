<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $kind
 * @property int $version
 * @property string|null $title
 * @property bool $is_combinable
 * @property string $discount_type
 * @property int|null $discount_bp
 * @property int|null $fixed_amount_minor
 * @property int|null $min_subtotal_minor
 * @property int|null $usage_limit
 * @property int|null $per_customer_limit
 * @property int $usage_count
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property string $status
 * @property bool $is_tiered
 * @property string|null $tier_basis
 * @property int|null $buy_quantity
 * @property int|null $get_quantity
 * @property int|null $get_discount_bp
 * @property int|null $min_quantity
 * @property int|null $max_subtotal_minor
 * @property int|null $max_quantity
 * @property int|null $min_area_mm2
 * @property int|null $max_area_mm2
 * @property int|null $offer_id
 * @property bool $includes_discounted_products
 * @property string $price_basis
 * @property bool $includes_services
 * @property bool $members_only
 * @property string|null $fixed_amount_fx_mode
 * @property list<string>|null $free_shipping_carriers
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['kind', 'title', 'discount_type', 'discount_bp', 'fixed_amount_minor', 'min_subtotal_minor', 'is_combinable', 'usage_limit', 'per_customer_limit', 'usage_count', 'starts_at', 'ends_at', 'status', 'version', 'is_tiered', 'tier_basis', 'buy_quantity', 'get_quantity', 'get_discount_bp', 'min_quantity', 'is_combinable_with_group_discount', 'max_subtotal_minor', 'max_quantity', 'min_area_mm2', 'max_area_mm2', 'offer_id', 'includes_discounted_products', 'price_basis', 'includes_services', 'members_only', 'fixed_amount_fx_mode', 'free_shipping_carriers'])]
final class Promotion extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_tiered' => 'boolean', 'includes_discounted_products' => 'boolean', 'includes_services' => 'boolean', 'members_only' => 'boolean', 'free_shipping_carriers' => 'array'];
    }

    /**
     * @return HasMany<PromotionTarget, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(PromotionTarget::class);
    }

    /**
     * @return HasMany<PromotionCode, $this>
     */
    public function codes(): HasMany
    {
        return $this->hasMany(PromotionCode::class);
    }

    /**
     * @return HasMany<PromotionEligibility, $this>
     */
    public function eligibilities(): HasMany
    {
        return $this->hasMany(PromotionEligibility::class);
    }

    /**
     * @return HasMany<PromotionTier, $this>
     */
    public function tiers(): HasMany
    {
        return $this->hasMany(PromotionTier::class)->orderBy('threshold_value');
    }
}
