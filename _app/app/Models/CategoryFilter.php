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
 * @property int $category_id
 * @property string $filter_key
 * @property int $sort_order
 * @property bool $is_open_by_default
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['category_id', 'filter_key', 'sort_order', 'is_open_by_default'])]
final class CategoryFilter extends Model
{
    #[\Override]
    public $timestamps = false;

    #[\Override]
    protected $table = 'category_filters';

    protected function casts(): array
    {
        return ['is_open_by_default' => 'boolean'];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
