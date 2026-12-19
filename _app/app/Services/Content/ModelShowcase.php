<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\PriceAtlas;
use App\Services\Pricing\PriceDisplay;
use App\Services\Reviews\RatingAverage;
use App\Services\Search\SearchProductCards;
use App\Services\Seo\Schema\PlainAmount;
use App\Services\Store\CategoryDescriptions;
use App\Services\Store\ListingCards;
use App\Services\Store\StoreMenu;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\DB;

/**
 * The model families of the Plise Perde Modelleri page (spec 102, ADR-0839): every published category with made-to-measure products
 * (the lines of the price map), in the order of the home page's model row, with what the shop itself knows of it. Nothing on the page
 * is written by hand: the price of one square metre, the products, colours, largest size and reviews are read from
 * the catalogue, so the page, its Markdown mirror and its JSON-LD cannot tell different figures.
 *
 * @phpstan-type Quote array{body: string, author: string, product: string}
 * @phpstan-type Family array{number: string, anchor: string, name: string, url: string, picture: ResponsiveImage|null, description: string|null, products: list<array<string, mixed>>, productCount: int, price: string, priceLowMinor: int, colours: int, largest: string|null, reviews: int, rating: string|null, quote: Quote|null}
 * @phpstan-type Showcase array{families: list<Family>, total: int, taxLabel: string|null, taxIncluded: bool, updated: array{date: string, iso: string}|null, currency: string}
 */
final readonly class ModelShowcase
{
    private const int CATEGORY_LIMIT = 12;

    private const int QUOTE_MIN_CHARACTERS = 60;

    private const int QUOTE_MAX_CHARACTERS = 360;

    public function __construct(private StoreMenu $menu, private CategoryDescriptions $descriptions, private PriceAtlas $atlas, private PriceDisplay $display, private MoneyFormatter $money, private SizeFormatter $sizes, private ShopClock $clock, private SearchProductCards $products, private ListingCards $cards, private PlainAmount $amounts, private GeneralSettings $general) {}

    /**
     * @return Showcase
     */
    public function for(string $locale): array
    {
        $families = [];

        foreach ($this->models($locale) as $model) {
            $families[] = $this->family($model['category'], $model['productIds'], $model['prices'], $locale, count($families) + 1);
        }

        $updated = $this->atlas->updatedAt();

        return [
            'families' => $families,
            'total' => count($families),
            'taxLabel' => $this->display->cardLabel(),
            'taxIncluded' => $this->display->includesTax($this->display->zone()),
            'updated' => $updated === null ? null : ['date' => $this->clock->displayDate($updated, $locale), 'iso' => $updated->toIso8601String()],
            'currency' => $this->display->currencyCode($this->display->zone()),
        ];
    }

    /**
     * The model families that hold any of these products, as category cards (the home page's model row): for a page that leads to the
     * models without their figures.
     *
     * @param  list<int>  $productIds
     * @return list<array<string, mixed>>
     */
    public function categoriesOf(array $productIds, string $locale): array
    {
        return array_column(array_filter($this->models($locale), static fn (array $model): bool => array_intersect($model['productIds'], $productIds) !== []), 'category');
    }

    /**
     * Product cards that show the whole range: the first product of every family, then the second of every family, until `$limit`.
     * Spare parts and sample sets are no model, so they never take a place.
     *
     * @return list<array<string, mixed>>
     */
    public function samples(string $locale, int $limit): array
    {
        $byFamily = array_column($this->models($locale), 'productIds');
        $ids = [];

        for ($row = 0, $rows = max([0, ...array_map(count(...), $byFamily)]); $row < $rows && count($ids) < $limit; $row++) {
            array_push($ids, ...array_filter(array_column($byFamily, $row)));
        }

        return array_map(fn ($item): array => $this->cards->card($item, false), $this->products->for(array_slice($ids, 0, $limit), $locale));
    }

    /**
     * The families as an offer catalogue of the page's structured data: the price of one square metre of each, its lowest when its
     * products price apart (`UnitPriceSpecification`, unit MTK). Offers only, never `Product` nodes: the product rich result stays with
     * the product pages (as on the prices page, ADR-0826).
     *
     * @param  Showcase  $showcase
     * @return array<string, mixed>
     */
    public function offerCatalog(array $showcase, string $url, string $name): array
    {
        $offers = $showcase['families'];

        if ($offers === []) {
            return [];
        }

        $price = fn (int $minor): string => $this->amounts->of($minor, $showcase['currency']);

        return [
            '@type' => 'OfferCatalog',
            '@id' => $url.'#models',
            'name' => $name,
            'numberOfItems' => count($offers),
            'itemListElement' => array_map(fn (array $family): array => [
                '@type' => 'Offer',
                'name' => $family['name'],
                'url' => rtrim($this->general->site_url, '/').$family['url'],
                'price' => $price($family['priceLowMinor']),
                'priceCurrency' => $showcase['currency'],
                'priceSpecification' => [
                    '@type' => 'UnitPriceSpecification',
                    'price' => $price($family['priceLowMinor']),
                    'priceCurrency' => $showcase['currency'],
                    'valueAddedTaxIncluded' => $showcase['taxIncluded'],
                    'referenceQuantity' => ['@type' => 'QuantitativeValue', 'value' => 1, 'unitCode' => 'MTK'],
                ],
            ], $offers),
        ];
    }

    /**
     * The root categories that are models, in menu order, with their products and square metre prices. Only a made-to-measure family is a
     * model: spare parts and sample sets have no line on the price map.
     *
     * @return list<array{category: array<string, mixed>, productIds: non-empty-list<int>, prices: non-empty-list<int>}>
     */
    private function models(string $locale): array
    {
        $squareMetre = $this->squareMetrePrices($locale);
        $models = [];

        foreach ($this->descriptions->attach($this->menu->rootsIn($locale, self::CATEGORY_LIMIT), $locale) as $category) {
            $prices = $squareMetre[(int) $category['id']] ?? null;
            $productIds = $this->productIds((int) $category['id']);

            if ($prices !== null && $productIds !== []) {
                $models[] = ['category' => $category, 'productIds' => $productIds, 'prices' => $prices];
            }
        }

        return $models;
    }

    /**
     * @param  array<string, mixed>  $category
     * @param  list<int>  $productIds
     * @param  non-empty-list<int>  $prices  the square metre prices of the family's lines, as shown
     * @return Family
     */
    private function family(array $category, array $productIds, array $prices, string $locale, int $position): array
    {
        $url = (string) $category['url'];
        $low = min($prices);
        $high = max($prices);
        $zone = $this->display->zone();
        $format = fn (int $minor): string => $this->money->format($this->display->money($minor, $zone), $locale);
        $limits = $this->limits($productIds);
        $ratings = DB::table('reviews')->where('status', 'approved')->whereIn('product_id', $productIds)->selectRaw('count(*) as total, avg(rating) as average')->first();
        $reviewCount = (int) ($ratings->total ?? 0);
        $picture = $category['picture'] ?? null;

        return [
            'number' => str_pad((string) $position, 2, '0', STR_PAD_LEFT),
            'anchor' => basename(rtrim($url, '/')),
            'name' => (string) $category['name'],
            'url' => $url,
            'picture' => $picture instanceof ResponsiveImage ? $picture : null,
            'description' => is_string($category['description'] ?? null) ? $category['description'] : null,
            'products' => array_map(fn ($item): array => $this->cards->card($item, false), $this->products->for($productIds, $locale)),
            'productCount' => count($productIds),
            'price' => $low === $high ? $format($low) : (string) __('store.models_page.price_range', ['low' => $format($low), 'high' => $format($high)], $locale),
            'priceLowMinor' => $low,
            'colours' => DB::table('product_colours')->whereIn('product_id', $productIds)->distinct()->count('colour_id'),
            'largest' => $limits['maxWidth'] === null || $limits['maxHeight'] === null ? null : $this->sizes->centimetreSize($limits['maxWidth'], $limits['maxHeight'], $locale),
            'reviews' => $reviewCount,
            'rating' => $ratings === null || $reviewCount === 0 ? null : RatingAverage::display((float) $ratings->average, $locale),
            'quote' => $this->quote($productIds, $locale),
        ];
    }

    /**
     * The shown price of one square metre of every line of the price map, by the category its products belong to first: a category
     * priced alike is one line, a category whose products price apart (Gece Gündüz) has one line for each of them.
     *
     * @return array<int, non-empty-list<int>>
     */
    private function squareMetrePrices(string $locale): array
    {
        $rows = $this->atlas->table($locale)['rows'];
        $primary = DB::table('category_product')->where('is_primary', true)->whereIn('product_id', array_column($rows, 'productId'))->pluck('category_id', 'product_id');
        $prices = [];

        foreach ($rows as $row) {
            $categoryId = $primary[$row['productId']] ?? null;

            // A line without a price at one square metre says nothing about the family; a family with no priced line is left out.
            if ($categoryId !== null && $row['prices'][0] !== null) {
                $prices[(int) $categoryId][] = $row['prices'][0];
            }
        }

        return $prices;
    }

    /**
     * The published products whose first category is this one, in catalogue order.
     *
     * @return list<int>
     */
    private function productIds(int $categoryId): array
    {
        return array_values(array_map('intval', DB::table('products')
            ->join('category_product', 'category_product.product_id', '=', 'products.id')
            ->where('category_product.category_id', $categoryId)->where('category_product.is_primary', true)
            ->where('products.status', PublicationStatus::Published->value)
            ->orderBy('products.catalog_sort_key')->orderBy('products.id')
            ->pluck('products.id')->all()));
    }

    /**
     * The widest and tallest size the family is made in, in millimetres, as its products' own limits say (the product page shows the
     * same limits).
     *
     * @param  list<int>  $productIds
     * @return array{maxWidth: int|null, maxHeight: int|null}
     */
    private function limits(array $productIds): array
    {
        $row = DB::table('products')->whereIn('id', $productIds)->selectRaw('max(max_width_mm) as max_width, max(max_height_mm) as max_height')->first();
        $value = static fn (mixed $millimetres): ?int => is_numeric($millimetres) && (int) $millimetres > 0 ? (int) $millimetres : null;

        return ['maxWidth' => $value($row->max_width ?? null), 'maxHeight' => $value($row->max_height ?? null)];
    }

    /**
     * The fullest five-star review written in the language shown, of a reasonable length; none when the family has no such review,
     * so a page never quotes a buyer in a language the buyer did not write in.
     *
     * @param  list<int>  $productIds
     * @return Quote|null
     */
    private function quote(array $productIds, string $locale): ?array
    {
        $review = DB::table('reviews')->join('product_translations', static function ($join) use ($locale): void {
            $join->on('product_translations.product_id', '=', 'reviews.product_id')->where('product_translations.locale', '=', $locale);
        })
            ->where('reviews.status', 'approved')->where('reviews.locale', $locale)->where('reviews.rating', 5)->whereIn('reviews.product_id', $productIds)
            ->whereRaw('length(reviews.body) between ? and ?', [self::QUOTE_MIN_CHARACTERS, self::QUOTE_MAX_CHARACTERS])
            ->whereNotNull('reviews.author_display_name')
            ->orderByRaw('length(reviews.body) desc')->orderBy('reviews.id')
            ->first(['reviews.body', 'reviews.author_display_name', 'product_translations.name']);

        return $review === null ? null : ['body' => trim((string) $review->body), 'author' => trim((string) $review->author_display_name), 'product' => (string) $review->name];
    }
}
