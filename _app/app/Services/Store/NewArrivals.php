<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Data\Pricing\ShownPrice;
use App\Enums\ModerationStatus;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Automations\BackInStockCardLink;
use App\Services\Cache\FailSoftCache;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\PricingReads;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Promotions\ProductCategoryIds;
use App\Services\Reviews\RatingAverage;
use App\Services\Routing\ContentUrl;
use App\ValueObjects\Money;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Product cards for the home page and the product page. Products without an address or a price in the visitor's language are left out, so a
 * card never leads to a 404; "new arrivals" shows only what can be bought now.
 */
final readonly class NewArrivals
{
    public const int COUNT = 4;

    /** The home page fills two rows of five cards on a wide screen (spec 070). */
    public const int HOME_COUNT = 10;

    public function __construct(private ContentUrl $urls, private ShownPriceResolver $prices, private PriceDisplay $display, private ProductAvailability $availability, private ProductCardMedia $pictures, private BackInStockCardLink $notifyLinks, private PricingReads $reads, private ProductCategoryIds $categories) {}

    /**
     * @return list<array{id: int, productId: int, inStock: bool, name: string, url: string, price: Money, compareAt: Money|null, sku: string|null, publicId: string, image: ResponsiveImage|null, notifyUrl: string|null, rating: float|null, ratingCount: int, size: string|null, extras: array{colours: list<string>, moreColours: int, secondImage: string|null}}>
     */
    public function latest(string $locale, int $limit = self::COUNT): array
    {
        $candidates = Product::query()->where('status', PublicationStatus::Published)->newestFirst()->limit($limit * 4)->get();

        return $this->buyable($candidates, $locale, $limit);
    }

    /**
     * Cards of the candidates that can be bought now, in their order, up to a limit. Stock and price of all candidates are worked out
     * from rows read once for the whole list, not once per product (LST-14).
     *
     * @param  EloquentCollection<int, Product>  $candidates
     * @return list<array{id: int, productId: int, inStock: bool, name: string, url: string, price: Money, compareAt: Money|null, sku: string|null, publicId: string, image: ResponsiveImage|null, notifyUrl: string|null, rating: float|null, ratingCount: int, size: string|null, extras: array{colours: list<string>, moreColours: int, secondImage: string|null}}>
     */
    public function buyable(EloquentCollection $candidates, string $locale, int $limit): array
    {
        $cards = fn (): array => $this->forProducts($candidates->filter(fn (Product $product): bool => $this->availability->isInStock($product)), $locale, $limit);

        // Reading the rows together costs a fixed handful of queries; a single product is cheaper asked on its own.
        return $candidates->count() < 2 ? $cards() : $this->reads->during(array_values(array_map(static fn (Product $product): int => $product->id, $candidates->all())), $cards);
    }

    /**
     * The published products of the browser's remembered public ids, in that order.
     *
     * @param  list<string>  $publicIds
     * @return list<array<string, mixed>>
     */
    public function forPublicIds(array $publicIds, string $locale, int $limit): array
    {
        if ($publicIds === []) {
            return [];
        }

        $order = array_flip($publicIds);
        $products = Product::query()->whereIn('public_id', $publicIds)->where('status', PublicationStatus::Published)->get()
            ->sortBy(static fn (Product $product): int => $order[$product->public_id] ?? PHP_INT_MAX);

        return $this->forProducts($products, $locale, $limit);
    }

    /**
     * Cards for the given products in their order, up to a limit; products without an address or price in the language are skipped.
     *
     * @param  iterable<Product>  $products
     * @return list<array{id: int, productId: int, inStock: bool, name: string, url: string, price: Money, compareAt: Money|null, sku: string|null, publicId: string, image: ResponsiveImage|null, notifyUrl: string|null, rating: float|null, ratingCount: int, size: string|null, extras: array{colours: list<string>, moreColours: int, secondImage: string|null}}>
     */
    public function forProducts(iterable $products, string $locale, int $limit): array
    {
        $products = collect($products);

        if ($products->isEmpty()) {
            return [];
        }

        // A single product is cheaper asked on its own than through the batch (see buyable()).
        return $products->count() < 2 ? $this->cards($products, $locale, $limit) : $this->reads->during(array_values($products->map(static fn (Product $product): int => $product->id)->all()), fn (): array => $this->cards($products, $locale, $limit));
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return list<array{id: int, productId: int, inStock: bool, name: string, url: string, price: Money, compareAt: Money|null, sku: string|null, publicId: string, image: ResponsiveImage|null, notifyUrl: string|null, rating: float|null, ratingCount: int, size: string|null, extras: array{colours: list<string>, moreColours: int, secondImage: string|null}}>
     */
    private function cards(Collection $products, string $locale, int $limit): array
    {
        $cards = [];
        $zone = $this->display->zone();
        $this->categories->primeMany(array_values($products->map(static fn (Product $product): int => $product->id)->all()));

        // One translations query and one slug query for the whole list, not one per product (strict lazy loading would fail the page).
        new EloquentCollection($products->all())->loadMissing(['translations' => static function (Relation $translations) use ($locale): void {
            $translations->getBaseQuery()->where('locale', $locale);
        }, 'media', 'variants.fabricOption.translations']);

        $ids = $products->map(static fn (Product $product): int => $product->id)->all();
        $slugs = Slug::query()->whereIn('product_id', $ids)->where('locale', $locale)->pluck('slug', 'product_id');
        // Cards show only the average and the number of approved reviews, and nothing for a product without one (YRM-23).
        $ratings = DB::table('reviews')->where('status', ModerationStatus::Approved->value)->whereIn('product_id', $ids)->groupBy('product_id')->selectRaw('product_id, sum(rating) as rating_sum, count(*) as total')->get()->keyBy('product_id');

        foreach ($products as $product) {
            $slug = $slugs->get($product->id);
            $name = $product->translated('name', $locale);

            if (! is_string($slug) || ! is_string($name) || ! $product->isPublishedIn($locale)) {
                continue;
            }

            $price = $this->prices->forProduct($product, null, $zone);

            if (! $price instanceof ShownPrice) {
                continue;
            }

            $rating = $ratings->get($product->id);

            $cards[] = [
                'id' => $product->id,
                'productId' => $product->id,
                'inStock' => $this->inStock($product),
                'name' => $name,
                'url' => $this->urls->path($slug, $locale),
                'price' => $this->display->money($price->priceMinor, $zone),
                'compareAt' => $price->compareAtMinor === null ? null : $this->display->money($price->compareAtMinor, $zone),
                'sku' => $product->variants->sortBy(['sort_order', 'id'])->first()?->sku_key,
                'publicId' => $product->public_id,
                'image' => $this->pictures->card($product, $name, $locale),
                'notifyUrl' => $this->notifyLinks->for($product, $this->urls->path($slug, $locale), 'product_slider'),
                'rating' => $rating === null ? null : (float) RatingAverage::decimal((int) $rating->rating_sum, (int) $rating->total),
                'ratingCount' => $rating === null ? 0 : (int) $rating->total,
                'size' => app(CardSize::class)->of($product, $locale),
                'extras' => app(CardExtras::class)->for($product, $locale),
            ];

            if (count($cards) === $limit) {
                break;
            }
        }

        return $cards;
    }

    /**
     * A sold-out card says so (spec 064). The same short-lived answer the "tell me" link of a card reads.
     */
    private function inStock(Product $product): bool
    {
        if ($this->reads->holds($product->id)) {
            return $this->availability->isInStock($product);
        }

        return app(FailSoftCache::class)->remember('card:in-stock:'.$product->id, config()->integer('search.stock_cache_seconds'), fn (): bool => $this->availability->isInStock($product));
    }
}
