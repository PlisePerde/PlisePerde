<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Content\HomeSliderBlock;
use App\Services\Content\PublishedPosts;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\StartingPrice;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\LlmsHeader;
use App\Services\Seo\RelatedLinks;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\HomeCampaign;
use App\Services\Store\HomeContent;
use App\Services\Store\ProductText;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;

/**
 * The home page mirror (ai-llm.md §2, Q-73): the one document an AI agent reads to understand what the shop is and where to go next.
 * It states the summary the SEO panel holds for the home page, what the shop does and the service area, how an order works, then
 * the categories, the featured products with their starting price, the guides and the newest articles, every entry linking its
 * own mirror. Everything comes from the same data and settings the pages use.
 */
final readonly class HomeMirror
{
    private const int FEATURED_PRODUCTS = 12;

    private const int LATEST_POSTS = 5;

    public function __construct(
        private MirrorRenderer $renderer,
        private GeneralSettings $general,
        private SeoMetaResolver $seo,
        private LlmsHeader $header,
        private ContentUrl $urls,
        private ContentAlternates $alternates,
        private RelatedLinks $related,
        private StartingPrice $prices,
        private ProductMirror $productMirror,
        private ProductText $text,
        private PublishedPosts $posts,
        private HomeCampaign $campaign,
        private HomeContent $home,
        private MoneyFormatter $money,
    ) {}

    public function render(string $locale, string $canonical): string
    {
        return $this->renderer->inLocale($locale, fn (): string => $this->renderer->render('home', $locale, [
            'brand' => $this->general->brand_name,
            'slogan' => trim((string) ($this->general->brand_slogan[$locale] ?? '')) ?: null,
            'summary' => $this->summary($locale),
            'serviceArea' => $this->header->summary($locale) ?: null,
            'canonical' => $canonical,
            'campaign' => $this->campaignOf($locale),
            'slides' => $this->slides($locale),
            'steps' => array_values((array) trans('mirror_rich.order_steps', [], $locale)),
            'finder' => $this->finder($locale),
            'categories' => $this->categories($locale),
            'models' => $this->models($locale),
            'prices' => $this->prices($locale),
            'products' => $this->products($locale),
            'guides' => array_map(fn (array $link): array => ['name' => $link['name'], 'url' => $this->mirrorUrl($link['slug'], $locale)], $this->related->guides($locale)),
            'posts' => $this->latestPosts($locale),
        ]));
    }

    /**
     * The campaign area the home page shows now (eyebrow, title, text and buttons), so the mirror says what the page says.
     *
     * @return array{eyebrow: ?string, title: string, body: ?string, buttons: list<array{label: string, url: string}>}|null
     */
    private function campaignOf(string $locale): ?array
    {
        $card = $this->campaign->for($locale);

        if ($card === null) {
            return null;
        }

        return [
            'eyebrow' => $card['eyebrow'],
            'title' => $card['title'],
            'body' => $card['body'] === null ? null : $this->text->plain($card['body']),
            'buttons' => array_map(fn (array $button): array => ['label' => $button['label'], 'url' => $button['external'] ? $button['url'] : $this->absolute($button['url'])], $card['buttons']),
        ];
    }

    /**
     * The slides of the home page slider as the page shows them; the first one carries the page's h1 (SEO-05c). A slide that repeats
     * the campaign is left out, because the campaign has its own section.
     *
     * @return list<array{eyebrow: ?string, title: string, text: ?string, buttons: list<array{label: string, url: string}>}>
     */
    private function slides(string $locale): array
    {
        $slider = collect($this->home->blocks($locale) ?? [])->first(static fn (array $block): bool => ($block['type'] ?? null) === HomeSliderBlock::TYPE);
        $campaign = $this->campaign->for($locale)['title'] ?? null;
        $slides = [];

        foreach ((array) ($slider['slides'] ?? []) as $slide) {
            if (! is_array($slide) || ! is_string($slide['title'] ?? null) || $slide['title'] === $campaign) {
                continue;
            }

            $slides[] = [
                'eyebrow' => is_string($slide['eyebrow'] ?? null) ? $slide['eyebrow'] : null,
                'title' => $slide['title'],
                'text' => is_string($slide['text'] ?? null) ? $this->text->plain($slide['text']) : null,
                'buttons' => array_values(array_map(fn (array $button): array => ['label' => (string) $button['label'], 'url' => ($button['external'] ?? false) ? (string) $button['url'] : $this->absolute((string) $button['url'])], array_filter((array) ($slide['buttons'] ?? []), is_array(...)))),
            ];
        }

        return $slides;
    }

    /**
     * The needs of the fabric finder block and the categories that answer them, as the page shows them; null while the block is not on the page.
     *
     * @return array{title: string, needs: list<array{title: string, text: string|null, picks: list<array{name: string, url: string, reason: string, facts: list<array{label: string, value: string}>}>}>}|null
     */
    private function finder(string $locale): ?array
    {
        $finder = $this->home->fabricFinder($locale);

        if ($finder === null) {
            return null;
        }

        $needs = [];

        foreach ($finder['needs'] as $need) {
            $picks = [];

            foreach ($need['picks'] as $pick) {
                $picks[] = ['name' => $pick['name'], 'url' => $this->absolute($pick['path']), 'reason' => $pick['reason'], 'facts' => $pick['facts']];
            }

            $needs[] = ['title' => $need['title'], 'text' => $need['text'], 'picks' => $picks];
        }

        return ['title' => $finder['title'] ?? (string) __('store.home.finder_title'), 'needs' => $needs];
    }

    private function summary(string $locale): ?string
    {
        $text = $this->seo->row(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale)?->meta_description;

        return is_string($text) && trim($text) !== '' ? trim((string) preg_replace('/\s+/u', ' ', $text)) : null;
    }

    /**
     * The heading, the sentence and the "view all" link of the model row as the page shows them; null while the page has no
     * built row (the default layout shows the default words, which the mirror then also uses).
     *
     * @return array{title: string, intro: string, all: array{label: string, url: string}|null}
     */
    private function models(string $locale): array
    {
        $rail = $this->home->modelRail($locale);
        $all = $rail['all'] ?? null;

        return [
            'title' => (string) ($rail['title'] ?? __('store.home.categories_title', ['brand' => $this->general->brand_name], $locale)),
            'intro' => (string) ($rail['intro'] ?? __('store.home.models_intro', [], $locale)),
            'all' => is_array($all) ? ['label' => (string) $all['label'], 'url' => rtrim($this->absolute((string) $all['url']), '/').'.md'] : null,
        ];
    }

    /**
     * The categories of the model row, in its order; a category the editor hid from the home page stays out of the mirror too.
     *
     * @return list<array{name: string, description: string|null, url: string}>
     */
    private function categories(string $locale): array
    {
        $shown = array_column($this->home->modelRail($locale)['items'] ?? [], 'category');
        $categories = Category::query()->with('translations')->where('status', PublicationStatus::Published)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get();

        if ($shown !== []) {
            $categories = $categories->filter(static fn (Category $category): bool => in_array($category->public_id, $shown, true))
                ->sortBy(static fn (Category $category): int => (int) array_search($category->public_id, $shown, true))->values();
        }

        $slugs = Slug::query()->whereIn('category_id', $categories->modelKeys())->where('locale', $locale)->pluck('slug', 'category_id');
        $this->seo->prime($categories);
        $listed = [];

        foreach ($categories as $category) {
            $slug = $slugs->get($category->id);
            $name = $category->translated('name', $locale);

            if (is_string($slug) && is_string($name) && $this->alternates->ready($category, $locale)) {
                $listed[] = ['name' => $name, 'description' => $this->text->plain($category->translated('description', $locale)), 'url' => $this->linkTo($category, $slug, $locale)];
            }
        }

        return $listed;
    }

    /**
     * The price section as the page shows it: heading, sentence and, tab by tab, the category with its products and their
     * starting prices; null while the page shows no such section (the mirror then lists the newest products).
     *
     * @return array{title: string, intro: string, groups: list<array{name: string, url: string, products: list<array{name: string, url: string, price: string|null}>}>}|null
     */
    private function prices(string $locale): ?array
    {
        $block = collect($this->home->blocks($locale) ?? [])->first(static fn (array $block): bool => ($block['type'] ?? null) === 'products' && isset($block['tabs']));

        if (! is_array($block)) {
            return null;
        }

        $mirror = fn (string $path): string => rtrim($this->absolute($path), '/').'.md';
        $groups = array_values(array_map(fn (array $tab): array => [
            'name' => (string) $tab['name'],
            'url' => $mirror((string) $tab['url']),
            'products' => array_values(array_map(fn (array $card): array => [
                'name' => (string) $card['name'],
                'url' => $mirror((string) $card['url']),
                'price' => ($card['price'] ?? null) instanceof Money ? $this->money->format($card['price'], $locale) : null,
            ], $tab['cards'])),
        ], $block['tabs']));

        return ['title' => (string) ($block['title'] ?? __('store.home.new_title', [], $locale)), 'intro' => (string) $block['intro'], 'groups' => $groups];
    }

    /**
     * @return list<array{name: string, intro: string|null, price: string|null, url: string}>
     */
    private function products(string $locale): array
    {
        $products = Product::query()->with('translations')->where('status', PublicationStatus::Published)->newestFirst()->limit(self::FEATURED_PRODUCTS * 3)->get();
        $slugs = Slug::query()->whereIn('product_id', $products->modelKeys())->where('locale', $locale)->pluck('slug', 'product_id');
        $this->seo->prime($products);
        $listed = [];

        foreach ($products as $product) {
            $slug = $slugs->get($product->id);

            if (! is_string($slug) || ! $this->alternates->ready($product, $locale)) {
                continue;
            }

            $breakdown = $this->prices->for($product);
            $listed[] = [
                'name' => (string) $product->translated('name', $locale),
                'intro' => $this->text->plain($product->translated('short_description', $locale)),
                'price' => $breakdown instanceof PriceBreakdown ? $this->productMirror->price($product, $breakdown, $locale) : null,
                'url' => $this->linkTo($product, $slug, $locale),
            ];

            if (count($listed) === self::FEATURED_PRODUCTS) {
                break;
            }
        }

        return $listed;
    }

    /**
     * @return list<array{title: string, excerpt: string|null, url: string, date: string|null}>
     */
    private function latestPosts(string $locale): array
    {
        return array_map(fn (array $post): array => [
            'title' => $post['title'],
            'excerpt' => $post['excerpt'] === null ? null : $this->text->plain($post['excerpt']),
            'url' => rtrim($this->absolute($post['url']), '/').'.md',
            'date' => $post['date']?->toDateString(),
        ], $this->posts->latest($locale, self::LATEST_POSTS));
    }

    private function absolute(string $path): string
    {
        return rtrim($this->general->site_url, '/').'/'.ltrim($path, '/');
    }

    /**
     * The mirror of a page when the page has one, its address otherwise.
     */
    private function linkTo(Model $model, string $slug, string $locale): string
    {
        $mirrored = $this->seo->row(SeoTarget::of($model), $locale)?->markdown_mirror_enabled !== false;

        return $mirrored ? $this->mirrorUrl($slug, $locale) : $this->urls->absolute($slug, $locale);
    }

    private function mirrorUrl(string $slug, string $locale): string
    {
        return rtrim($this->urls->absolute($slug, $locale), '/').'.md';
    }
}
