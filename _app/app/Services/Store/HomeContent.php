<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Product;
use App\Models\SeoMetadata;
use App\Services\Catalog\SoldQuantities;
use App\Services\Content\ContentBlockData;
use App\Services\Content\HomeBlocks;
use App\Services\Content\HomeFabricFinder;
use App\Services\Content\HomeSectionBlocks;
use App\Services\Content\HomeSliderBlock;
use App\Services\Content\PageBlocks;
use App\Services\Content\PublishedPosts;
use App\Services\Reviews\CustomerPhotos;
use App\Services\Reviews\StoreReviewService;
use App\Services\Social\InstagramFeed;
use App\Settings\AppearanceSettings;
use App\Settings\IntegrationSettings;
use App\ValueObjects\Money;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns the home page blocks of a language into what the storefront renders (ICR-15, ICR-16). A block without anything to show
 * (no products, no posts, no feed, no campaign) is dropped. Null means the language has no ready blocks and the home page keeps
 * its default layout.
 *
 * @phpstan-import-type FinderResult from FabricFinderPicks
 */
final readonly class HomeContent
{
    public function __construct(
        private HomeTicker $ticker,
        private HomeCampaign $campaign,
        private NewArrivals $arrivals,
        private PublishedPosts $posts,
        private InstagramFeed $instagram,
        private IntegrationSettings $integrations,
        private ContentBlockData $blockData,
        private StoreReviewService $storeReviews,
        private SoldQuantities $sold,
        private CustomerPhotos $photos,
        private HomeSlides $slides,
        private CategoryDescriptions $descriptions,
        private FabricFinderPicks $finder,
        private HomeModelRail $rail,
    ) {}

    /**
     * @return list<array<string, mixed>>|null
     */
    public function blocks(string $locale): ?array
    {
        $page = Page::query()->withTranslationIn($locale)->where('kind', Page::KIND_HOME)->first();
        $translation = $page?->translation($locale);

        if (! $translation instanceof PageTranslation || ! $translation->is_ready) {
            return null;
        }

        return $this->resolveAll((array) ($translation->content_blocks['blocks'] ?? []), $locale);
    }

    /**
     * The fabric finder of the home page in a language as the page shows it, or null while the page has none to show.
     *
     * @return FinderResult|null
     */
    public function fabricFinder(string $locale): ?array
    {
        $page = Page::query()->withTranslationIn($locale)->where('kind', Page::KIND_HOME)->first();
        $translation = $page?->translation($locale);

        if (! $translation instanceof PageTranslation || ! $translation->is_ready) {
            return null;
        }

        foreach ((array) ($translation->content_blocks['blocks'] ?? []) as $block) {
            if (is_array($block) && ($block['type'] ?? null) === HomeFabricFinder::TYPE) {
                return $this->finder->resolve($block, $locale);
            }
        }

        return null;
    }

    /**
     * The category block of the home page in a language as the page shows it, or null while the page has none.
     *
     * @return array<string, mixed>|null
     */
    public function modelRail(string $locale): ?array
    {
        foreach ($this->blocks($locale) ?? [] as $block) {
            if ($block['type'] === 'categories') {
                return $block;
            }
        }

        return null;
    }

    /**
     * Stored blocks as the storefront renders them; a block without anything to show is dropped.
     *
     * @param  array<array-key, mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    public function resolveAll(array $blocks, string $locale): array
    {
        $resolved = [];

        foreach ($blocks as $block) {
            $data = is_array($block) ? $this->resolve($block, $locale) : null;

            if ($data !== null) {
                $resolved[] = $data;
            }
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>|null
     */
    private function resolve(array $block, string $locale): ?array
    {
        $type = (string) ($block['type'] ?? '');
        $title = isset($block['title']) ? (string) $block['title'] : null;
        $data = match ($type) {
            HomeSliderBlock::TYPE => $this->slides->fromBlock($block, $locale),
            'campaign' => $this->wrap('campaign', $this->campaign->for($locale)),
            'categories' => $this->rail->resolve($block, $locale),
            'products' => (($block['source'] ?? null) === HomeBlocks::SOURCE_CATEGORY_TABS) ? $this->tabbedProducts($block, $locale) : $this->wrap('cards', $this->products($block, $locale)),
            'blog' => $this->wrap('posts', $this->posts->latest($locale, max(1, min(HomeBlocks::MAX_BLOG_ITEMS, (int) ($block['count'] ?? HomeBlocks::DEFAULT_BLOG_ITEMS))))),
            'instagram' => $this->instagramStrip($locale),
            'text' => is_string($block['text'] ?? null) && trim($block['text']) !== '' ? ['text' => $block['text']] : null,
            'faq' => $this->wrap('items', PageBlocks::faqItems(['blocks' => [$block]])),
            'contact' => $this->blockData->contactCard(),
            'image_text' => $this->blockData->fill([$block], $locale)[0],
            'steps', 'features' => $this->wrap('items', $block['items'] ?? null),
            'ticker' => $this->wrap('items', $this->ticker->items(array_values((array) ($block['items'] ?? [])), $locale)),
            'tiles' => $this->wrap('items', $this->blockData->tiles(array_values((array) ($block['items'] ?? [])))),
            'store_reviews' => $this->wrap('reviews', $this->storeReviews->latest((int) ($block['count'] ?? HomeSectionBlocks::DEFAULT_REVIEWS), $locale)),
            'customer_photos' => $this->wrap('photos', $this->photos->latest((int) ($block['count'] ?? HomeSectionBlocks::DEFAULT_PHOTOS), $locale)),
            HomeFabricFinder::TYPE => $this->finder->resolve($block, $locale),
            'cta' => ['eyebrow' => $block['eyebrow'] ?? null, 'button_label' => (string) ($block['button_label'] ?? ''), 'button_url' => (string) ($block['button_url'] ?? '')],
            default => null,
        };

        if ($data === null) {
            return null;
        }

        return ['type' => $type, 'title' => $title] + $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function instagramStrip(string $locale): ?array
    {
        $items = $this->instagram->items(config()->integer('social_feed.home_strip_count'));

        return $items === [] ? null : ['items' => $items, 'all_url' => $this->integrations->instagram_profile_url];
    }

    /**
     * The newest buyable products of each category card of the home page, one tab for each; a category with none keeps its tab and says so.
     *
     * @param  array<string, mixed>  $block
     * @return array{tabs: list<array{id: string, label: string, name: string, url: string, cards: list<array<string, mixed>>}>, intro: string}|null
     */
    private function tabbedProducts(array $block, string $locale): ?array
    {
        $count = max(1, min(HomeBlocks::MAX_ITEMS, (int) ($block['count'] ?? HomeBlocks::DEFAULT_ITEMS)));
        $tabs = [];
        $categories = $this->descriptions->attach($this->rail->shown($block), $locale);
        $searchNames = $this->searchNames(array_column($categories, 'category'), $locale);

        foreach ($categories as $category) {
            $candidates = Product::query()->where('status', PublicationStatus::Published)
                ->whereHas('categories', static fn (Builder $categories): Builder => $categories->where('public_id', $category['category']))
                ->newestFirst()->limit($count * 4)->get();
            $cards = $this->arrivals->buyable($candidates, $locale, $count);

            $tabs[] = ['id' => $category['category'], 'label' => (string) ($category['tile_title'] ?? $category['name']), 'name' => $searchNames[$category['category']] ?? (string) $category['name'], 'url' => (string) $category['url'], 'cards' => $cards];
        }

        $intro = is_string($block['intro'] ?? null) && trim($block['intro']) !== '' ? trim($block['intro']) : (string) __('store.home.new_description', [], $locale);

        return $tabs === [] ? null : ['tabs' => $tabs, 'intro' => $intro];
    }

    /**
     * The name search engines read for each category: the head of its SEO title in the panel, before the first ":" or "|" (the
     * part after it is a selling line). A category without an SEO title keeps its own name.
     *
     * @param  list<string>  $publicIds
     * @return array<string, string>
     */
    private function searchNames(array $publicIds, string $locale): array
    {
        return SeoMetadata::query()->join('categories', 'categories.id', '=', 'seo_metadata.category_id')
            ->whereIn('categories.public_id', $publicIds)->where('seo_metadata.locale', $locale)->whereNotNull('seo_metadata.meta_title')
            ->pluck('seo_metadata.meta_title', 'categories.public_id')
            ->map(static fn (mixed $title): string => trim((string) preg_split('/\s*[:|]\s*/u', (string) $title, 2)[0]))
            ->filter(static fn (string $name): bool => $name !== '')->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    /**
     * An empty value drops the block (ICR-16).
     *
     * @return array<string, mixed>|null
     */
    private function wrap(string $key, mixed $value): ?array
    {
        return $value === null || $value === [] ? null : [$key => $value];
    }

    /**
     * @param  array<string, mixed>  $block
     * @return list<array{name: string, url: string, price: Money}>
     */
    private function products(array $block, string $locale): array
    {
        $count = max(1, min(HomeBlocks::MAX_ITEMS, (int) ($block['count'] ?? HomeBlocks::DEFAULT_ITEMS)));
        $query = Product::query()->where('status', PublicationStatus::Published);

        if (($block['source'] ?? HomeBlocks::SOURCE_NEWEST) === HomeBlocks::SOURCE_SELECTED) {
            $ids = array_values(array_filter((array) ($block['product_ids'] ?? []), is_string(...)));
            $found = $query->whereIn('public_id', $ids)->get()->keyBy('public_id');
            $products = array_values(array_filter(array_map(static fn (string $id): ?Product => $found->get($id), $ids)));
        } elseif (($block['source'] ?? null) === HomeBlocks::SOURCE_BEST_SELLING) {
            // Only products that really sold; without a sale the block is dropped rather than filled with others (A-06).
            $units = array_filter($this->sold->for(array_values((clone $query)->pluck('id')->map(intval(...))->all()), app(AppearanceSettings::class)->best_seller_period_days ?? config()->integer('listing.best_seller_default_days')));
            arsort($units);
            $found = $query->whereIn('id', array_keys($units))->get()->keyBy('id');
            $products = array_values(array_filter(array_map(static fn (int $id): ?Product => $found->get($id), array_keys($units))));
        } else {
            if (($block['source'] ?? null) === HomeBlocks::SOURCE_CATEGORY) {
                $query->whereHas('categories', static fn (Builder $categories): Builder => $categories->where('public_id', (string) ($block['category_id'] ?? '')));
            }

            // A category lists in the catalogue order, the newest source by publication day (ADR-0746).
            if (($block['source'] ?? null) === HomeBlocks::SOURCE_CATEGORY) {
                $products = $query->inCatalogOrder()->limit($count * 4)->get()->all();
            } else {
                // "Newest" offers only what can be bought now, as the ready home page always did.
                return $this->arrivals->buyable($query->newestFirst()->limit($count * 4)->get(), $locale, $count);
            }
        }

        return $this->arrivals->forProducts($products, $locale, $count);
    }
}
