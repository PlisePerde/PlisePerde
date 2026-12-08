<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Observers\ListingCacheObserver;
use App\Observers\PriceVersionObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $option_group_id
 * @property int $option_id
 * @property int|null $price_adjustment_override_minor
 * @property int|null $price_matrix_id
 * @property bool $is_active
 * @property int $sort_order
 */
#[ObservedBy([PriceVersionObserver::class, ListingCacheObserver::class])]
#[Fillable(['product_id', 'option_group_id', 'option_id', 'price_adjustment_override_minor', 'price_matrix_id', 'is_active', 'sort_order'])]
final class ProductOption extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    #[\Override]
    protected $table = 'product_options';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function option(): BelongsTo
    {
        return $this->belongsTo(Option::class, 'option_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
