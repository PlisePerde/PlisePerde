<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPanelSlugs;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\IsNeverDeleted;
use App\Models\Concerns\RecordsAudit;
use App\Models\Contracts\ReviewableTranslations;
use App\Observers\ListingCacheObserver;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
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
 * @property int|null $parent_id
 * @property PublicationStatus $status
 * @property int $sort_order
 * @property bool $show_in_menus
 * @property int|null $google_product_category_id
 * @property int|null $redirect_category_id
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['public_id', 'parent_id', 'status', 'sort_order', 'show_in_menus', 'google_product_category_id', 'redirect_category_id'])]
final class Category extends Model implements HasMedia, ReviewableTranslations
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    use HasPanelSlugs;

    /** The one picture of a category (ICR-33), shown in sitemaps and category links. */
    public const string COVER_COLLECTION = 'cover';

    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    use HasPublicId;
    use HasStandardMedia;

    /** @use HasTranslations<CategoryTranslation> */
    use HasTranslations;

    use IsNeverDeleted;

    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'show_in_menus' => 'boolean',
        ];
    }

    protected function translationModel(): string
    {
        return CategoryTranslation::class;
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<CategoryFilter, $this>
     */
    public function filters(): HasMany
    {
        return $this->hasMany(CategoryFilter::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'category_product')->withPivot(['sort_order', 'is_primary', 'primary_key']);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER_COLLECTION)->singleFile();
    }
}
