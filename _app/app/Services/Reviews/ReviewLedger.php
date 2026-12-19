<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Localization\ShopClock;
use App\Services\Routing\ContentUrl;
use App\Services\Store\ProductCardMedia;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The review ledger of the customer reviews page (spec 109): the approved product reviews and the approved store reviews in one
 * list, newest first and nothing else (Ticari Reklam Yönetmeliği 28/B(3), (4): every heading in one place, one objective order,
 * no sorting by rating). A product review carries the product it is about, its address in the page's language, its card picture
 * and what the buyer chose (YRM-13); a store review carries its source, so a review copied from the shop's map profile never
 * passes for one verified by an order.
 *
 * @phpstan-type Scale array{products: array{count: int, average: string, products: int}|null, store: array{count: int, average: string, sources: list<string|null>}|null}
 * @phpstan-type Ledger array{scale: Scale, counts: array{all: int, products: int, store: int}, entries: list<Entry>, months: array<string, int>}
 * @phpstan-type Entry array{kind: 'product'|'store', key: string, rating: int, title: string|null, body: string|null, author: string, date: string, locale: string, reply: string|null, edited: bool, source: string|null, product: string|null, path: string|null, image: ResponsiveImage|null, choices: list<string>}
 */
final readonly class ReviewLedger
{
    public const string ALL = 'all';

    public const string PRODUCTS = 'products';

    public const string STORE = 'store';

    public const array KINDS = [self::ALL, self::PRODUCTS, self::STORE];

    public function __construct(private ContentUrl $urls, private ProductCardMedia $pictures, private ReviewLineSummary $lines, private ProductReviewHighlights $productReviews, private StoreReviewService $storeReviews, private ShopClock $clock) {}

    /**
     * The newest entries of the kind: the first `$limit` of each list, merged and cut again, so the merge is exact.
     *
     * @return list<Entry>
     */
    public function entries(string $kind, int $limit, string $locale): array
    {
        $entries = [
            ...($kind === self::STORE ? [] : $this->productEntries($limit, $locale)),
            ...($kind === self::PRODUCTS ? [] : $this->storeEntries($limit)),
        ];

        usort($entries, static fn (array $first, array $second): int => [$second['date'], $second['key']] <=> [$first['date'], $first['key']]);

        return array_slice($entries, 0, $limit);
    }

    /**
     * How many entries each choice of the filter lists.
     *
     * @return array{all: int, products: int, store: int}
     */
    public function counts(string $locale): array
    {
        $products = $this->listedProducts($locale)->count();
        $store = $this->storeReviews->listedCount();

        return [self::ALL => $products + $store, self::PRODUCTS => $products, self::STORE => $store];
    }

    /**
     * How many entries of the kind each of the shop's calendar months holds, so a month's heading counts the whole month and not
     * only the entries shown so far. Months are cut in the shop's time zone, the same way the entries are grouped.
     *
     * @return array<string, int> 2026-12 => count
     */
    public function monthCounts(string $kind, string $locale): array
    {
        $dates = [
            ...($kind === self::STORE ? [] : $this->listedProducts($locale)->pluck('r.created_at')->all()),
            ...($kind === self::PRODUCTS ? [] : DB::table('store_reviews')->where('status', 'approved')->pluck('created_at')->all()),
        ];

        return array_count_values(array_map(fn (mixed $date): string => $this->clock->monthKey((string) $date), $dates));
    }

    /**
     * The two measures of the page's scale: the product reviews with the number of products they cover, and the store reviews.
     *
     * @return Scale
     */
    public function scale(string $locale): array
    {
        $products = $this->productReviews->summary();
        $store = $this->storeReviews->summary();

        return [
            'products' => $products === null ? null : $products + ['products' => $this->listedProducts($locale)->distinct()->count('r.product_id')],
            'store' => $store === null ? null : $store + ['sources' => $this->storeSources()],
        ];
    }

    /**
     * The page as its first screen shows it, for the page's mirror (AGENTS rule 16): the scale, the counts, the first page of every
     * kind and how many reviews each month holds.
     *
     * @return Ledger
     */
    public function firstPage(string $locale): array
    {
        return [
            'scale' => $this->scale($locale),
            'counts' => $this->counts($locale),
            'entries' => $this->entries(self::ALL, config()->integer('reviews.page_size'), $locale),
            'months' => $this->monthCounts(self::ALL, $locale),
        ];
    }

    /**
     * The live numbers an editor may quote in the page's text (LiveFacts::REVIEW_TOKENS).
     *
     * @return array<string, string>
     */
    public function facts(string $locale): array
    {
        $counts = $this->counts($locale);

        return [
            '{review_count}' => (string) $counts[self::ALL],
            '{product_review_count}' => (string) $counts[self::PRODUCTS],
            '{store_review_count}' => (string) $counts[self::STORE],
            '{reviewed_product_count}' => (string) ($this->scale($locale)['products']['products'] ?? 0),
        ];
    }

    /**
     * @return list<Entry>
     */
    private function productEntries(int $limit, string $locale): array
    {
        $rows = $this->listedProducts($locale)
            ->orderByDesc('r.created_at')->orderByDesc('r.id')->limit($limit)
            ->get(['r.id', 'r.public_id', 'r.product_id', 'r.order_item_id', 'r.rating', 'r.title', 'r.body', 'r.author_display_name', 'r.created_at', 'r.locale', 'r.admin_reply', 'r.redacted_at', 't.name', 's.slug']);
        $products = Product::query()->with('media')->whereIn('id', $rows->pluck('product_id')->unique()->all())->get()->keyBy('id');
        $choices = $this->lines->for(array_values(array_filter($rows->pluck('order_item_id')->map(static fn (mixed $id): int => (int) $id)->all())), $locale);
        $entries = [];

        foreach ($rows as $row) {
            $product = $products->get((int) $row->product_id);

            $entries[] = [
                'kind' => 'product',
                'key' => 'p-'.$row->public_id,
                'rating' => (int) $row->rating,
                'title' => self::text($row->title),
                'body' => self::text($row->body),
                'author' => (string) $row->author_display_name,
                'date' => (string) $row->created_at,
                'locale' => (string) $row->locale,
                'reply' => is_string($row->admin_reply) && $row->admin_reply !== '' ? $row->admin_reply : null,
                'edited' => $row->redacted_at !== null,
                'source' => null,
                'product' => (string) $row->name,
                'path' => $this->urls->path((string) $row->slug, $locale),
                'image' => $product instanceof Product ? $this->pictures->card($product, (string) $row->name, $locale) : null,
                'choices' => $choices[(int) $row->order_item_id] ?? [],
            ];
        }

        return $entries;
    }

    /**
     * @return list<Entry>
     */
    private function storeEntries(int $limit): array
    {
        $entries = [];

        foreach (DB::table('store_reviews')->where('status', 'approved')->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get() as $row) {
            $entries[] = [
                'kind' => 'store',
                'key' => 's-'.$row->public_id,
                'rating' => (int) $row->rating,
                'title' => null,
                'body' => self::text($row->body),
                'author' => (string) $row->author_display_name,
                'date' => (string) $row->created_at,
                'locale' => (string) $row->locale,
                'reply' => is_string($row->admin_reply) && $row->admin_reply !== '' ? $row->admin_reply : null,
                'edited' => $row->redacted_at !== null,
                'source' => is_string($row->source) && $row->source !== '' ? $row->source : null,
                'product' => null,
                'path' => null,
                'image' => null,
                'choices' => [],
            ];
        }

        return $entries;
    }

    /**
     * The approved reviews of published products that have a name and an address in the language: a review of a product that
     * cannot be opened is not listed.
     */
    private function listedProducts(string $locale): Builder
    {
        return DB::table('reviews as r')->join('products as p', 'p.id', '=', 'r.product_id')
            ->join('product_translations as t', static fn ($join) => $join->on('t.product_id', '=', 'r.product_id')->where('t.locale', $locale))
            ->join('slugs as s', static fn ($join) => $join->on('s.product_id', '=', 'r.product_id')->where('s.locale', $locale))
            ->where('r.status', 'approved')->where('p.status', PublicationStatus::Published->value);
    }

    /**
     * The sources the listed store reviews come from, those written on this site (null) first, then the most frequent.
     *
     * @return list<string|null>
     */
    private function storeSources(): array
    {
        return array_values(DB::table('store_reviews')->where('status', 'approved')
            ->selectRaw('source, COUNT(*) AS review_count')->groupBy('source')
            ->orderByRaw('CASE WHEN source IS NULL THEN 0 ELSE 1 END')->orderByDesc('review_count')->orderBy('source')
            ->pluck('source')->map(static fn (mixed $source): ?string => is_string($source) && $source !== '' ? $source : null)->unique()->all());
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? ContactDetailMask::apply($value) : null;
    }
}
