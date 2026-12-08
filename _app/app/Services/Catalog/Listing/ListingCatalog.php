<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Data\Pricing\ShownPrice;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\DeployStamp;
use App\Services\Cache\FailSoftCache;
use App\Services\Catalog\Colours\ProductColours;
use App\Services\Catalog\SoldQuantities;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\PricingReads;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Promotions\ProductSalePrice;
use App\Services\Reviews\RatingAverage;
use App\Services\Routing\ContentUrl;
use App\Services\Store\CardExtras;
use App\Services\Store\CardSize;
use App\Services\Store\ProductCardMedia;
use App\Settings\AppearanceSettings;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Builds and caches the listing snapshot of a category (LST-14, LST-15, T-2.13.03.b). The key holds the category, language,
 * pricing zone (region) and price list; saving a catalog record bumps the "listing" version and orphans every snapshot.
 */
final readonly class ListingCatalog
{
    public const string CACHE_GROUP = 'listing';

    private const string PRICE_LIST = 'standard';

    private const int BUILD_LOCK_SECONDS = 15;

    private const int BUILD_WAIT_SECONDS = 5;

    public function __construct(
        private ProductColours $colours,
        private CacheVersions $versions,
        private ShownPriceResolver $prices,
        private PriceDisplay $display,
        private ProductAvailability $availability,
        private ContentUrl $urls,
        private AppearanceSettings $appearance,
        private ListingFacets $facets,
        private SoldQuantities $sold,
        private ProductCardMedia $pictures,
        private ProductSalePrice $sales,
        private FailSoftCache $cache,
        private PricingReads $reads,
    ) {}

    public function snapshot(Category $category, string $locale): ListingSnapshot
    {
        $zone = $this->display->zone();
        $key = implode(':', ['listing', $this->versions->current(self::CACHE_GROUP), DeployStamp::current(), $category->id, $locale, $zone->code_key ?? 'none', self::PRICE_LIST]);

        $cached = ListingSnapshot::fromCache($this->cache->get($key));

        if ($cached instanceof ListingSnapshot) {
            return $cached;
        }

        // One request builds a cold entry while the others are handed the last good copy (ARC-01-0092); without one they wait for
        // it. When the wait is too long, or the store cannot lock at all, the visitor builds its own copy rather than getting an error.
        $staleKey = implode(':', ['listing-last', $category->id, $locale, $zone->code_key ?? 'none', self::PRICE_LIST]);
        $lock = null;

        try {
            $lock = Cache::lock($key.':build', self::BUILD_LOCK_SECONDS);

            if (! $lock->get()) {
                $last = ListingSnapshot::fromCache($this->cache->get($staleKey));

                if ($last instanceof ListingSnapshot) {
                    return $last;
                }

                $lock->block(self::BUILD_WAIT_SECONDS);
            }
        } catch (LockTimeoutException) {
            return $this->build($category, $locale, $zone);
        } catch (Throwable $exception) {
            $this->cache->failed($exception);

            return $this->build($category, $locale, $zone);
        }

        try {
            $ready = ListingSnapshot::fromCache($this->cache->get($key));

            if ($ready instanceof ListingSnapshot) {
                return $ready;
            }

            $snapshot = $this->build($category, $locale, $zone);
            $this->cache->put($key, $snapshot->toArray(), config()->integer('listing.cache_seconds'));
            $this->cache->put($staleKey, $snapshot->toArray(), config()->integer('listing.stale_seconds'));

            return $snapshot;
        } finally {
            rescue(static fn (): bool => $lock->release(), false, false);
        }
    }

    private function build(Category $category, string $locale, ?Zone $zone): ListingSnapshot
    {
        $products = $category->products()->where('status', PublicationStatus::Published)->orderByPivot('sort_order')->inCatalogOrder()->get();
        $items = $this->items($products, $locale, $zone);

        return new ListingSnapshot($items, $this->facets->build($items, $locale));
    }

    /**
     * The card rows of the given products in their order; products without a name or address in the language are left out.
     * Category pages and the search results share this so a card always carries the same price, stock, rating and picture.
     *
     * @param  Collection<int, Product>  $products
     * @return list<ListingItem>
     */
    public function items(Collection $products, string $locale, ?Zone $zone): array
    {
        // One query for the pictures and one for the names of the whole list; the long description texts are not read for a card.
        $products->loadMissing(['media', 'variants.fabricOption.translations', 'translations' => static fn (Relation $translations): Relation => $translations->where('locale', $locale)->where('is_ready', true)->select(['id', 'product_id', 'locale', 'name', 'is_ready'])]);
        $ids = array_values(array_map(static fn (Product $product): int => $product->id, $products->all()));

        $slugs = DB::table('slugs')->where('locale', $locale)->whereIn('product_id', $ids)->pluck('slug', 'product_id');
        $ratings = DB::table('reviews')->where('status', 'approved')->whereIn('product_id', $ids)->groupBy('product_id')->selectRaw('product_id, sum(rating) as rating_sum, count(*) as total')->get()->keyBy('product_id');
        $sold = $this->sold->for($ids, $this->appearance->best_seller_period_days ?? config()->integer('listing.best_seller_default_days'));
        $options = DB::table('product_options')->where('is_active', true)->whereIn('product_id', $ids)->get(['product_id', 'option_id'])->groupBy('product_id');

        $colours = $this->colours->listed($ids, $locale);

        $this->sales->primeCategories($ids);

        // Prices and stock of the whole list are worked out from rows read once for all of its products (LST-14).
        return $this->reads->during($ids, fn (): array => $this->cards($products, $locale, $zone, $slugs, $ratings, $sold, $options, $colours));
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  BaseCollection<int|string, mixed>  $slugs  product id => slug
     * @param  BaseCollection<int|string, \stdClass>  $ratings  by product id
     * @param  array<int|string, mixed>  $sold  product id => sold pieces
     * @param  BaseCollection<int|string, BaseCollection<int, \stdClass>>  $options  by product id
     * @param  array<int, list<array{id: int, family: string, hex: string, sort: int}>>  $colours  by product id
     * @return list<ListingItem>
     */
    private function cards(Collection $products, string $locale, ?Zone $zone, BaseCollection $slugs, BaseCollection $ratings, array $sold, BaseCollection $options, array $colours): array
    {
        $items = [];

        foreach ($products->values() as $position => $product) {
            $name = $product->translated('name', $locale);
            $slug = $slugs[$product->id] ?? null;

            if (! is_string($name) || ! is_string($slug)) {
                continue;
            }

            $rating = $ratings->get($product->id);
            $price = $this->prices->forProduct($product, null, $zone);
            $items[] = new ListingItem(
                $product->id,
                $name,
                $this->urls->path($slug, $locale),
                $price?->priceMinor,
                $this->display->currencyCode($zone),
                $this->availability->isInStock($product),
                $price instanceof ShownPrice && $price->compareAtMinor !== null,
                $rating === null ? 0.0 : (float) RatingAverage::decimal((int) $rating->rating_sum, (int) $rating->total),
                $rating === null ? 0 : (int) $rating->total,
                $product->published_at?->getTimestamp() ?? 0,
                $position,
                (int) ($sold[$product->id] ?? 0),
                $product->measure('min_width_mm'), $product->measure('max_width_mm'), $product->measure('min_height_mm'), $product->measure('max_height_mm'),
                array_values(array_map(static fn (\stdClass $row): int => (int) $row->option_id, ($options->get($product->id) ?? collect())->all())),
                $price?->compareAtMinor,
                $this->pictures->card($product, $name, $locale),
                $product->variants->sortBy(['sort_order', 'id'])->first()?->sku_key,
                $product->public_id,
                app(CardSize::class)->of($product, $locale),
                app(CardExtras::class)->for($product, $locale),
                $colours[$product->id] ?? [],
            );
        }

        return $items;
    }
}
