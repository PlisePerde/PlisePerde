<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * A product, category, variant, brand or tag a promotion includes or excludes. `target_key` is derived from the kind and the value.
 *
 * @property int $id
 * @property int $promotion_id
 * @property string $target_kind
 * @property int|null $product_id
 * @property int|null $category_id
 * @property int|null $variant_id
 * @property string|null $brand
 * @property string|null $tag
 * @property bool $is_excluded
 * @property string $target_key
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['promotion_id', 'target_kind', 'product_id', 'category_id', 'variant_id', 'brand', 'tag', 'is_excluded', 'target_key'])]
final class PromotionTarget extends Model
{
    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['is_excluded' => 'boolean'];
    }
}
