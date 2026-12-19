<?php

declare(strict_types=1);

namespace App\Services\Content;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The block document of the home page (ICR-15): a version and a list of blocks of the known types. Texts are plain, trimmed and
 * never stored as markup; a block without content drops out. Reuses the page FAQ rules for the `faq` block.
 */
final class HomeBlocks
{
    public const int VERSION = 1;

    public const int MAX_BYTES = 524288;

    public const array TYPES = [HomeSliderBlock::TYPE, 'campaign', 'categories', 'products', 'blog', 'instagram', 'text', 'image_text', 'faq', 'contact', 'steps', 'features', 'ticker', 'store_reviews', 'customer_photos', 'tiles', 'cta', HomeFabricFinder::TYPE, 'gallery', 'article', 'about'];

    public const string SOURCE_NEWEST = 'newest';

    public const string SOURCE_SELECTED = 'selected';

    public const string SOURCE_CATEGORY = 'category';

    public const string SOURCE_BEST_SELLING = 'best_selling';

    /** The newest products in tabs, one tab for each category card of the home page. */
    public const string SOURCE_CATEGORY_TABS = 'category_tabs';

    public const array PRODUCT_SOURCES = [self::SOURCE_NEWEST, self::SOURCE_CATEGORY_TABS, self::SOURCE_SELECTED, self::SOURCE_CATEGORY, self::SOURCE_BEST_SELLING];

    /** The id of the products section on the home page: other pages and the slider lead to it. */
    public const string PRODUCTS_ANCHOR = 'products';

    public const int DEFAULT_BLOG_ITEMS = 3;

    public const int MAX_BLOG_ITEMS = 6;

    public const int MAX_ITEMS = 12;

    public const int DEFAULT_ITEMS = 4;

    private const int MAX_TITLE = 120;

    private const int MAX_INTRO = 300;

    private const int MAX_LABEL = 60;

    private const int MAX_PUBLIC_ID = 26;

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return array{v: int, blocks: list<array<string, mixed>>}
     */
    public static function document(array $blocks): array
    {
        $clean = [];
        $hasSlider = false;
        $hasFinder = false;

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : $block;
            $normalised = match ($type) {
                // A page carries one slider; a second one would compete for the heading and the first picture.
                HomeSliderBlock::TYPE => $hasSlider ? null : HomeSliderBlock::normalise($data),
                'campaign', 'instagram', 'contact' => ['type' => $type] + self::titled($data),
                'categories' => self::categories($data),
                'products' => self::products($data),
                'blog' => ['type' => 'blog', 'count' => self::count($data['count'] ?? null, self::DEFAULT_BLOG_ITEMS)] + self::titled($data),
                'text' => self::text($data),
                'faq' => self::faq($data),
                'image_text' => RichBlocks::imageText($data),
                'steps' => HomeSectionBlocks::steps($data),
                'features' => HomeSectionBlocks::features($data),
                'ticker' => HomeSectionBlocks::ticker($data),
                'store_reviews' => HomeSectionBlocks::storeReviews($data),
                'customer_photos' => HomeSectionBlocks::customerPhotos($data),
                'gallery' => HomeSectionBlocks::gallery($data),
                'article' => HomeSectionBlocks::article($data),
                'about' => HomeSectionBlocks::about($data),
                'cta' => HomeSectionBlocks::callToAction($data),
                'tiles' => HomeSectionBlocks::tiles($data),
                // One finder is enough; a second would offer the same choice twice.
                HomeFabricFinder::TYPE => $hasFinder ? null : HomeFabricFinder::normalise($data),
                default => null,
            };

            if ($normalised !== null) {
                $clean[] = $normalised;
                $hasSlider = $hasSlider || $type === HomeSliderBlock::TYPE;
                $hasFinder = $hasFinder || $type === HomeFabricFinder::TYPE;
            }
        }

        $document = ['v' => self::VERSION, 'blocks' => $clean];

        if (strlen(json_encode($document, JSON_THROW_ON_ERROR)) > self::MAX_BYTES) {
            throw new InvalidArgumentException('The home content is too large.');
        }

        return $document;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title?: string}
     */
    private static function titled(array $data): array
    {
        $title = self::plain($data['title'] ?? null, self::MAX_TITLE);

        return $title === '' ? [] : ['title' => $title];
    }

    /**
     * The category cards block; the categories listed in `hidden_category_ids` are left out of its cards only. `intro` is the
     * sentence beside the heading, `link_page_id` the page the height line beside the row leads to, with `link_label` on it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function categories(array $data): array
    {
        $intro = self::plain($data['intro'] ?? null, self::MAX_INTRO);
        $page = self::publicId($data['link_page_id'] ?? null);
        $label = self::plain($data['link_label'] ?? null, self::MAX_LABEL);

        return ['type' => 'categories'] + self::titled($data) + self::hiddenCategories($data)
            + ($intro === '' ? [] : ['intro' => $intro])
            + ($page === '' ? [] : ['link_page_id' => $page] + ($label === '' ? [] : ['link_label' => $label]));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{hidden_category_ids?: list<string>}
     */
    private static function hiddenCategories(array $data): array
    {
        $hidden = array_values(array_unique(array_filter(array_map(self::publicId(...), (array) ($data['hidden_category_ids'] ?? [])), static fn (string $id): bool => $id !== '')));

        return $hidden === [] ? [] : ['hidden_category_ids' => $hidden];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function products(array $data): ?array
    {
        $source = in_array($data['source'] ?? null, self::PRODUCT_SOURCES, true) ? (string) $data['source'] : self::SOURCE_NEWEST;
        $block = ['type' => 'products', 'source' => $source, 'count' => self::count($data['count'] ?? null, self::DEFAULT_ITEMS)] + self::titled($data);

        if ($source === self::SOURCE_SELECTED) {
            $ids = array_values(array_unique(array_filter(array_map(self::publicId(...), (array) ($data['product_ids'] ?? [])), static fn (string $id): bool => $id !== '')));

            return $ids === [] ? null : $block + ['product_ids' => $ids];
        }

        if ($source === self::SOURCE_CATEGORY_TABS) {
            $intro = self::plain($data['intro'] ?? null, self::MAX_INTRO);

            return $block + self::hiddenCategories($data) + ($intro === '' ? [] : ['intro' => $intro]);
        }

        if ($source === self::SOURCE_CATEGORY) {
            $category = self::publicId($data['category_id'] ?? null);

            return $category === '' ? null : $block + ['category_id' => $category];
        }

        return $block;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function text(array $data): ?array
    {
        $body = self::plain($data['text'] ?? null, 5000);

        return $body === '' ? null : ['type' => 'text', 'text' => $body] + self::titled($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function faq(array $data): ?array
    {
        $document = PageBlocks::document([['type' => 'faq', 'data' => $data]]);

        return $document['blocks'] === [] ? null : $document['blocks'][0] + self::titled($data);
    }

    private static function count(mixed $value, int $default): int
    {
        return is_numeric($value) ? max(1, min(self::MAX_ITEMS, (int) $value)) : $default;
    }

    public static function publicId(mixed $value): string
    {
        $id = is_string($value) ? trim($value) : '';

        return preg_match('/^[0-9A-Za-z]{'.self::MAX_PUBLIC_ID.'}$/', $id) === 1 ? Str::upper($id) : '';
    }

    private static function plain(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, $max) : '';
    }
}
