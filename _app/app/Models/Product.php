<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PricingStrategy;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPanelSlugs;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\IsNeverDeleted;
use App\Models\Contracts\ReviewableTranslations;
use App\Observers\ListingCacheObserver;
use App\Observers\PriceVersionObserver;
use App\Observers\ProductPublicationObserver;
use App\Observers\ProductVideoObserver;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property Carbon|null $updated_at
 * @property string $public_id
 * @property ProductType $type
 * @property PricingStrategy $pricing_strategy
 * @property bool $is_fixed_price_exception
 * @property PublicationStatus $status
 * @property int $tax_class_id
 * @property string|null $price_vat_display
 * @property int|null $default_width_mm
 * @property int|null $default_height_mm
 * @property int|null $min_width_mm
 * @property int|null $max_width_mm
 * @property int|null $min_height_mm
 * @property int|null $max_height_mm
 * @property int|null $min_billable_area_mm2
 * @property int|null $tolerance_mm
 * @property bool $has_stock_tracking
 * @property bool $has_cords
 * @property array{related?: list<int|string>, complementary?: list<int|string>, guide_page_id?: int|string|null}|null $curation
 * @property bool $has_electrics
 * @property int|null $production_lead_days
 * @property int|null $production_lead_days_min
 * @property int $price_version
 * @property int|null $package_padding_mm
 * @property string|null $brand
 * @property string|null $video_url
 * @property string|null $video_file
 * @property string|null $measure_video_url
 * @property string|null $install_video_url
 * @property CarbonImmutable|null $measure_video_added_at
 * @property CarbonImmutable|null $install_video_added_at
 * @property CarbonImmutable|null $video_added_at
 * @property string|null $origin_country_code
 * @property string|null $hs_code
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $archived_at
 */
#[ObservedBy([PriceVersionObserver::class, ListingCacheObserver::class, ProductPublicationObserver::class, ProductVideoObserver::class])]
#[Fillable(['public_id', 'type', 'pricing_strategy', 'is_fixed_price_exception', 'status', 'tax_class_id', 'price_vat_display', 'default_width_mm', 'default_height_mm', 'min_width_mm', 'max_width_mm', 'min_height_mm', 'max_height_mm', 'min_billable_area_mm2', 'tolerance_mm', 'has_stock_tracking', 'production_lead_days', 'production_lead_days_min', 'price_version', 'package_padding_mm', 'brand', 'published_at', 'archived_at', 'hs_code', 'origin_country_code', 'has_cords', 'has_electrics', 'curation', 'video_url', 'video_file', 'measure_video_url', 'install_video_url'])]
final class Product extends Model implements HasMedia, ReviewableTranslations
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasPanelSlugs;
    use HasPublicId;
    use HasStandardMedia;

    /** @use HasTranslations<ProductTranslation> */
    use HasTranslations;

    use IsNeverDeleted;

    public const string GALLERY_COLLECTION = 'gallery';

    #[\Override]
    protected $table = 'products';

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'pricing_strategy' => PricingStrategy::class,
            'is_fixed_price_exception' => 'boolean',
            'status' => PublicationStatus::class,
            'has_stock_tracking' => 'boolean',
            'curation' => 'array',
            'has_cords' => 'boolean',
            'has_electrics' => 'boolean',
            'published_at' => 'datetime',
            'video_added_at' => 'datetime',
            'measure_video_added_at' => 'datetime',
            'install_video_added_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * A size column of a made-to-measure product (`min_width_mm`, `default_height_mm`…); null for every other type. A draft whose
     * type was changed keeps the stored values for the way back, so everything outside the product form reads sizes here.
     */
    public function measure(string $column): ?int
    {
        if (! $this->type->requiresDimensions()) {
            return null;
        }

        $value = $this->getAttribute($column);

        return $value === null ? null : (int) $value;
    }

    protected function translationModel(): string
    {
        return ProductTranslation::class;
    }

    /**
     * @return BelongsTo<TaxClass, $this>
     */
    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class, 'tax_class_id');
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * @return HasMany<ProductOptionGroup, $this>
     */
    public function optionGroupLinks(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class);
    }

    /**
     * @return HasMany<OptionRule, $this>
     */
    public function optionRules(): HasMany
    {
        return $this->hasMany(OptionRule::class);
    }

    /**
     * @return HasMany<ProductOption, $this>
     */
    public function optionLinks(): HasMany
    {
        return $this->hasMany(ProductOption::class);
    }

    /**
     * @return HasMany<ProductZoneExclusion, $this>
     */
    public function zoneExclusions(): HasMany
    {
        return $this->hasMany(ProductZoneExclusion::class);
    }

    /**
     * @return HasMany<ProductZoneTaxOverride, $this>
     */
    public function taxOverrides(): HasMany
    {
        return $this->hasMany(ProductZoneTaxOverride::class);
    }

    /**
     * @return HasMany<ProductDimensionLimit, $this>
     */
    public function dimensionLimits(): HasMany
    {
        return $this->hasMany(ProductDimensionLimit::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product')->withPivot(['sort_order', 'is_primary', 'primary_key']);
    }

    /**
     * Stock code order (ADR-0746); a product without an active stock code comes last.
     *
     * @param  Builder<self>|BelongsToMany<self, Category>  $query
     */
    #[Scope]
    protected function inCatalogOrder(Builder|BelongsToMany $query): void
    {
        $query->orderByRaw('products.catalog_sort_key is null')->orderBy('products.catalog_sort_key')->orderBy('products.id');
    }

    /**
     * The newest publication day first; products published on one day keep the stock code order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByRaw('date(products.published_at) desc');
        $this->inCatalogOrder($query);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::GALLERY_COLLECTION);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return Collection<int, self> keyed by id, with their texts
     */
    public static function keyedWithTranslations(array $ids): Collection
    {
        return self::query()->with('translations')->whereIn('id', $ids)->get()->keyBy('id');
    }

    public static function publishedOrFail(int $id): self
    {
        return self::query()->where('id', $id)->where('status', PublicationStatus::Published)->firstOrFail();
    }
}
