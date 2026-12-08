<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VariantStatus;
use App\Models\Concerns\IsNeverDeleted;
use App\Models\Concerns\RecordsAudit;
use App\Observers\CatalogOrderObserver;
use App\Observers\ListingCacheObserver;
use App\Observers\PriceVersionObserver;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $product_id
 * @property string $sku_key
 * @property string $option_signature
 * @property int|null $fabric_option_id
 * @property int|null $material_id
 * @property int $base_price_minor
 * @property VariantStatus $status
 * @property int $sort_order
 * @property string|null $gtin
 * @property string|null $mpn
 * @property int|null $package_length_mm
 * @property int|null $package_width_mm
 * @property int|null $package_height_mm
 * @property int|null $weight_g
 */
#[ObservedBy([CatalogOrderObserver::class, PriceVersionObserver::class, ListingCacheObserver::class])]
#[Fillable(['product_id', 'sku_key', 'option_signature', 'fabric_option_id', 'material_id', 'base_price_minor', 'status', 'sort_order', 'gtin', 'mpn', 'package_length_mm', 'package_width_mm', 'package_height_mm', 'weight_g'])]
final class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    use IsNeverDeleted;
    use RecordsAudit;

    public const string AUDIT_LOG = 'pricing';

    #[\Override]
    protected $table = 'product_variants';

    protected function casts(): array
    {
        return [
            'status' => VariantStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function fabricOption(): BelongsTo
    {
        return $this->belongsTo(Option::class, 'fabric_option_id');
    }

    /**
     * @return HasMany<VariantPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(VariantPrice::class, 'variant_id');
    }
}
