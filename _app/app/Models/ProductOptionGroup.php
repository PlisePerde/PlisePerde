<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $option_group_id
 * @property bool $is_required
 * @property int|null $default_option_id
 * @property int $sort_order
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['product_id', 'option_group_id', 'is_required', 'default_option_id', 'sort_order'])]
final class ProductOptionGroup extends Model
{
    #[\Override]
    protected $table = 'product_option_groups';

    #[\Override]
    public $timestamps = false;

    protected static function booted(): void
    {
        // A group that only describes the product is never a choice the buyer must make (K-02).
        self::saving(static function (self $link): void {
            // The whole row is read, so a link can still be saved on a database that does not have the column yet.
            if ((bool) OptionGroup::query()->find($link->option_group_id)?->getAttribute('is_feature_only')) {
                $link->is_required = false;
                $link->default_option_id = null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<OptionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(OptionGroup::class, 'option_group_id');
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function defaultOption(): BelongsTo
    {
        return $this->belongsTo(Option::class, 'default_option_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
