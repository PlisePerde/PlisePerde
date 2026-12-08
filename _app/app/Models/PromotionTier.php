<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * One step of a tiered percent promotion: from this threshold (units or minor amount) the discount is `discount_bp`.
 *
 * @property int $id
 * @property int $promotion_id
 * @property int $threshold_value
 * @property int $discount_bp
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['promotion_id', 'threshold_value', 'discount_bp'])]
final class PromotionTier extends Model
{
    #[\Override]
    public $timestamps = false;
}
