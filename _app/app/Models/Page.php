<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPanelSlugs;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\HasTranslations;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * A CMS page (docs/04-database/schema/content.md): kind, status and the per-language texts; the address is in `slugs`.
 *
 * @property int $id
 * @property string $public_id
 * @property string $kind
 * @property string $template_key
 * @property string|null $home_key
 * @property PublicationStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $publish_at
 * @property int|null $author_user_id
 * @property int|null $cover_media_id
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['kind', 'template_key', 'legal_document_id', 'status', 'home_key', 'published_at', 'publish_at', 'author_user_id', 'cover_media_id'])]
final class Page extends Model implements HasMedia
{
    use HasPanelSlugs;
    use HasStandardMedia;

    /** The card picture of a comparison page; it is kept in a readable folder (`uploads.readable_folders`). */
    public const string COVER_COLLECTION = 'cover';

    /** The one `kind` of the home page, edited on its own screen. */
    public const string KIND_HOME = 'home';

    /** The one systems hub page that lists every system page (spec 078). */
    public const string KIND_SYSTEM_HUB = 'system_hub';

    /** A page of one system (horizontal, vertical, ...) that belongs to the hub. */
    public const string KIND_SYSTEM = 'system';

    /** @var list<string> the kinds edited on the Systems screen instead of the Pages screen */
    public const array SYSTEM_KINDS = [self::KIND_SYSTEM_HUB, self::KIND_SYSTEM];

    /** The one comparisons hub page that lists every comparison page (spec 079). */
    public const string KIND_COMPARISON_HUB = 'comparison_hub';

    /** A page that sets the pleated blind against one other blind system; it belongs to the comparisons hub. */
    public const string KIND_COMPARISON_ITEM = 'comparison_item';

    /** @var list<string> the kinds edited on the Comparisons screen instead of the Pages screen */
    public const array COMPARISON_KINDS = [self::KIND_COMPARISON_HUB, self::KIND_COMPARISON_ITEM];

    /** The one "Hizmet Bölgeleri" hub page that leads to the country page (spec 080). */
    public const string KIND_SERVICE_REGION_HUB = 'service_region_hub';

    /** A page of one country, province, area or district; its place in the tree is in `service_regions`. */
    public const string KIND_SERVICE_REGION = 'service_region';

    /** @var list<string> the kinds edited on the Service Regions screen instead of the Pages screen */
    public const array SERVICE_REGION_KINDS = [self::KIND_SERVICE_REGION_HUB, self::KIND_SERVICE_REGION];

    /** The one usage areas hub page that lists every usage area page by group (spec 081). */
    public const string KIND_USAGE_AREA_HUB = 'usage_area_hub';

    /** A page about one space or use of pleated blinds (office, kitchen, caravan ...); its group is in `usage_areas`. */
    public const string KIND_USAGE_AREA = 'usage_area';

    /** @var list<string> the kinds edited on the Usage Areas screen instead of the Pages screen */
    public const array USAGE_AREA_KINDS = [self::KIND_USAGE_AREA_HUB, self::KIND_USAGE_AREA];

    /** The one Our Services hub page that lists the shop's services (spec 082). */
    public const string KIND_SERVICE_OFFERING_HUB = 'service_offering_hub';

    /** A page about one service the shop offers (sample, survey, measurement support, installation, project); its key is in `service_offerings`. */
    public const string KIND_SERVICE_OFFERING = 'service_offering';

    /** @var list<string> the kinds edited on the Our Services screen instead of the Pages screen */
    public const array SERVICE_OFFERING_KINDS = [self::KIND_SERVICE_OFFERING_HUB, self::KIND_SERVICE_OFFERING];

    /** The one brands hub page that lists every brand page (spec 083). */
    public const string KIND_BRAND_HUB = 'brand_hub';

    /** A page about one brand; its name as products spell it is in `brands`. Served under the brand segment, never at the root. */
    public const string KIND_BRAND = 'brand';

    /** The one mounting hub page (pleated blind installation) that lists every mounting type page (spec 084). */
    public const string KIND_MOUNTING_HUB = 'mounting_hub';

    /** A page about one mounting type (screw, adhesive, hook, portray, bracket, motor); its place on the hub is in `mountings`. */
    public const string KIND_MOUNTING = 'mounting';

    /** The one catalogues hub page that lists every catalogue page (spec 085). */
    public const string KIND_CATALOG_HUB = 'catalog_hub';

    /** A page presenting one product group (pleated, honeycomb, duette); the category it lists is in `catalog_pages`. */
    public const string KIND_CATALOG = 'catalog';

    /** @var list<string> the kinds edited on the Catalogues screen instead of the Pages screen */
    public const array CATALOG_KINDS = [self::KIND_CATALOG_HUB, self::KIND_CATALOG];

    /** @var list<string> the kinds edited on the Mountings screen instead of the Pages screen */
    public const array MOUNTING_KINDS = [self::KIND_MOUNTING_HUB, self::KIND_MOUNTING];

    /** @var list<string> the kinds edited on the Brands screen instead of the Pages screen */
    public const array BRAND_KINDS = [self::KIND_BRAND_HUB, self::KIND_BRAND];

    /** A blog category page; its place among the categories is in `blog_categories`. Served under the category segment, never at the root (ADR-0803). */
    public const string KIND_BLOG_CATEGORY = 'blog_category';

    /** @var list<string> the kinds edited on the Blog Categories screen instead of the Pages screen */
    public const array BLOG_CATEGORY_KINDS = [self::KIND_BLOG_CATEGORY];

    /** The one corporate hub page that lists the corporate pages (spec 090). */
    public const string KIND_CORPORATE_HUB = 'corporate_hub';

    /** A corporate page (about, references, gallery, sustainability, child safety, dealership, bank accounts); which one is named by its `corporate_pages` row. */
    public const string KIND_CORPORATE = 'corporate';

    /** @var list<string> the kinds edited on the Corporate screen instead of the Pages screen */
    public const array CORPORATE_KINDS = [self::KIND_CORPORATE_HUB, self::KIND_CORPORATE];

    /** A single information page (spec 087); which one is named by its `info_pages` row. */
    public const string KIND_INFO = 'info';

    /** @var list<string> the kinds edited on the information page screens instead of the Pages screen (the FAQ page keeps its own kind and is told apart by its `info_pages` row) */
    public const array INFO_KINDS = [self::KIND_INFO];

    public const string TEMPLATE_DEFAULT = 'default';

    /** The page the product wizard opens to explain measuring (ICR-22). */
    public const string TEMPLATE_MEASURING_GUIDE = 'measuring-guide';

    /** @var list<string> */
    public const array TEMPLATES = [self::TEMPLATE_DEFAULT, self::TEMPLATE_MEASURING_GUIDE];

    use HasPublicId;

    /**
     * @return HasOne<ServiceRegion, $this>
     */
    public function serviceRegion(): HasOne
    {
        return $this->hasOne(ServiceRegion::class);
    }

    /**
     * @return HasOne<UsageArea, $this>
     */
    public function usageArea(): HasOne
    {
        return $this->hasOne(UsageArea::class);
    }

    /**
     * @return HasOne<ServiceOffering, $this>
     */
    public function serviceOffering(): HasOne
    {
        return $this->hasOne(ServiceOffering::class);
    }

    /**
     * @return HasOne<InfoPage, $this>
     */
    public function info(): HasOne
    {
        return $this->hasOne(InfoPage::class);
    }

    /**
     * @return HasOne<CatalogPage, $this>
     */
    public function catalog(): HasOne
    {
        return $this->hasOne(CatalogPage::class);
    }

    /**
     * @return HasOne<CorporatePage, $this>
     */
    public function corporate(): HasOne
    {
        return $this->hasOne(CorporatePage::class);
    }

    /**
     * The picture groups of the gallery page, in the page's order (spec 095).
     *
     * @return HasMany<GalleryGroup, $this>
     */
    public function galleryGroups(): HasMany
    {
        return $this->hasMany(GalleryGroup::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<Mounting, $this>
     */
    public function mounting(): HasOne
    {
        return $this->hasOne(Mounting::class);
    }

    /**
     * @return HasOne<Brand, $this>
     */
    public function brand(): HasOne
    {
        return $this->hasOne(Brand::class);
    }

    /**
     * @return HasOne<BlogCategory, $this>
     */
    public function blogCategory(): HasOne
    {
        return $this->hasOne(BlogCategory::class);
    }

    /** @use HasTranslations<PageTranslation> */
    use HasTranslations;

    /**
     * The picture chosen for the page, while it is not in the bin.
     *
     * @return BelongsTo<Media, $this>
     */
    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id')->notTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER_COLLECTION)->singleFile();
    }

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'publish_at' => 'datetime', 'status' => PublicationStatus::class];
    }

    protected function translationModel(): string
    {
        return PageTranslation::class;
    }
}
