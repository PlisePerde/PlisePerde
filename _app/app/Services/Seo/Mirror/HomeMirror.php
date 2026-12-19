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
use App\Services\Localization\LanguageLabel;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Pricing\StartingPrice;
use App\Services\Reviews\RatingAverage;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\BlocksMarkdown;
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
 * It states the summary the SEO panel holds for the home page, what the shop does and the service area, then the page's sections in
 * the order the page shows them (AGENTS rule 16): slider, strip, models, prices, the two choice cards, gallery, reviews, blog shelf
 * and article, every entry linking its own mirror; the guides and the contact card close it. Everything comes from the same data and
 * settings the pages use.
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
            'serviceArea' => $this->header->serviceArea($locale),
            'canonical' => $canonical,
            'campaign' => $this->campaignOf($locale),
            'slides' => $this->slides($locale),
            'order' => $this->order($locale),
            'ticker' => $this->ticker($locale),
            'finder' => $this->finder($locale),
            'gallery' => $this->gallery($locale),
            'storeReviews' => $this->storeReviews($locale),
            'categories' => $this->categories($locale),
            'models' => $this->models($locale),
            'prices' => $this->prices($locale),
            'products' => $this->products($locale),
            'guides' => array_map(fn (array $link): array => ['name' => $link['name'], 'url' => $this->mirrorUrl($link['slug'], $locale)], $this->related->guides($locale)),
            'blog' => $this->blog($locale),
            'article' => $this->article($locale),
            'about' => $this->about($locale),
            // The questions under the article (spec 097), as the page shows them.
            'faq' => $this->seo->faqOf($this->seo->row(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale)),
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
     * @return array{title: string, needs: list<array{title: string, text: string|null, picks: list<array{name: string, url: string, reason: string, facts: list<array{label: string, value: string}>}>}>, mounting: array{title: string, summary: string|null, name: string, url: string}|null}|null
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
                $picks[] = ['name' => $pick['name'], 'url' => rtrim($this->absolute($pick['path']), '/').'.md', 'reason' => $pick['reason'], 'facts' => $pick['facts']];
            }

            $needs[] = ['title' => $need['title'], 'text' => $need['text'], 'picks' => $picks];
        }

        $mounting = $finder['mounting'] ?? null;

        return [
            'title' => $finder['title'] ?? (string) __('store.home.finder_title'),
            'needs' => $needs,
            'mounting' => $mounting === null ? null : ['title' => (string) __('store.home.mounting_title'), 'summary' => $mounting['summary'], 'name' => $mounting['name'], 'url' => rtrim($mounting['url'], '/').'.md'],
        ];
    }

    /**
     * The sections in the order the page shows them, by block type; the default layout (no page built yet) has a fixed order.
     *
     * @return list<string>
     */
    private function order(string $locale): array
    {
        $blocks = $this->home->blocks($locale);

        if ($blocks === null) {
            return [HomeSliderBlock::TYPE, 'campaign', 'ticker', 'categories', 'products', 'store_reviews', 'blog'];
        }

        return array_values(array_unique(array_map(static fn (array $block): string => (string) ($block['type'] ?? ''), $blocks)));
    }

    /**
     * The about section as the page shows it: the heading, the brand's paragraphs and the facts beside them (ADR-0853).
     *
     * @return array{title: string, paragraphs: list<string>, facts: list<array{label: string, value: string}>, link: array{label: string, url: string}|null}|null
     */
    private function about(string $locale): ?array
    {
        $block = collect($this->home->blocks($locale) ?? [])->first(static fn (array $block): bool => ($block['type'] ?? null) === 'about');

        if (! is_array($block)) {
            return null;
        }

        $link = $block['link'] ?? null;

        return [
            'title' => (string) $block['title'],
            'subtitle' => $block['subtitle'] ?? null,
            'paragraphs' => array_values(array_map(strval(...), (array) $block['paragraphs'])),
            'facts' => array_values(array_map(static fn (array $fact): array => ['label' => (string) $fact['label'], 'value' => implode('; ', (array) $fact['lines'])], (array) $block['facts'])),
            'link' => is_array($link) ? ['label' => (string) $link['label'], 'url' => url((string) $link['url'])] : null,
        ];
    }

    /**
     * The running strip's items (title and sentence) as the page shows them, each once.
     *
     * @return list<array{title: string, text: string}>
     */
    private function ticker(string $locale): array
    {
        $block = collect($this->home->blocks($locale) ?? [])->first(static fn (array $block): bool => ($block['type'] ?? null) === 'ticker');

        return is_array($block) ? array_values(array_map(static fn (array $item): array => ['title' => (string) $item['title'], 'text' => (string) $item['text']], (array) $block['items'])) : [];
    }

    /**
     * The gallery strip as the page shows it (spec 095): heading, sentence, every photo with its description and address, and the
     * gallery page's mirror; null while the page shows no strip.
     *
     * @return array{title: string, intro: string|null, photos: list<array{alt: string, group: string, url: string}>, all: string}|null
     */
    private function gallery(string $locale): ?array
    {
        $block = collect($this->home->blocks($locale) ?? [])->first(static fn (array $block): bool => ($block['type'] ?? null) === 'gallery');

        if (! is_array($block)) {
            return null;
        }

        return [
            'title' => (string) $block['heading'],
            'intro' => is_string($block['intro'] ?? null) ? $this->text->plain($block['intro']) : null,
            'photos' => array_values(array_map(fn (array $photo): array => ['alt' => $photo['image']->alt, 'group' => (string) $photo['group'], 'url' => $this->absolute($photo['image']->url)], (array) $block['photos'])),
            'all' => rtrim((string) $block['url'], '/').'.md',
        ];
    }

    /**
     * The reviews section as the page shows it (spec 087 design.md, "Ana sayfa değerlendirmeler bölümü"): the shop's column and
     * the products' column, each with its heading, its rating and its reviews; a product review leads to that product's mirror.
     *
     * @return list<array{title: string, score: string|null, reviews: list<array{line: string, text: string, reply: string|null, product: array{label: string, url: string}|null}>, all: string|null}>
     */
    private function storeReviews(string $locale): array
    {
        $blocks = $this->home->blocks($locale);
        $block = $blocks === null ? $this->home->defaultReviews($locale) : collect($blocks)->first(static fn (array $block): bool => ($block['type'] ?? null) === 'store_reviews');

        if (! is_array($block)) {
            return [];
        }

        $columns = [];

        if (is_array($block['store'] ?? null)) {
            $columns[] = $this->reviewColumn((string) ($block['title'] ?? __('store.store_reviews.title', [], $locale)), $block['store'], $locale)
                + ['all' => rtrim($this->absolute((string) parse_url((string) $block['store']['all'], PHP_URL_PATH)), '/').'.md'];
        }

        if (is_array($block['products'] ?? null)) {
            $columns[] = $this->reviewColumn((string) ($block['products_title'] ?? __('store.home.product_reviews_title', [], $locale)), $block['products'], $locale) + ['all' => null];
        }

        return $columns;
    }

    /**
     * @param  array<string, mixed>  $column
     * @return array{title: string, score: string|null, reviews: list<array{line: string, text: string, reply: string|null, product: array{label: string, url: string}|null}>}
     */
    private function reviewColumn(string $title, array $column, string $locale): array
    {
        $summary = is_array($column['summary'] ?? null) ? $column['summary'] : null;
        $clock = app(ShopClock::class);
        $text = static fn (mixed $value): ?string => is_string($value) && $value !== '' ? $value : null;

        return [
            'title' => $title,
            'score' => $summary === null ? null : (string) __('product_reviews.page.badge', ['average' => RatingAverage::display((string) $summary['average'], $locale), 'count' => trim(trans_choice('store.reviews.count', (int) $summary['count'], ['count' => $summary['count']], $locale))], $locale),
            'reviews' => array_values(array_map(fn (array $review): array => [
                'line' => implode(' · ', array_filter([
                    (string) $review['author'],
                    $clock->displayDate((string) $review['date']),
                    in_array($review['source'] ?? null, ['google_maps', 'owner'], true) ? (string) __('store.store_reviews.source_'.$review['source'], [], $locale) : null,
                    trim(trans_choice('shopping.rating.stars', (int) $review['rating'], ['count' => (int) $review['rating']], $locale)),
                    $review['locale'] !== $locale ? (string) __('product_reviews.written_in', ['language' => LanguageLabel::of((string) $review['locale'], $locale)], $locale) : null,
                ])),
                'text' => implode(' ', array_filter([$text($review['title'] ?? null) === null ? null : '**'.$review['title'].'**', $text($review['body'] ?? null)])),
                'reply' => $text($review['reply'] ?? null),
                'product' => isset($review['product'], $review['path']) ? ['label' => __('store.offers.view', [], $locale).': '.$review['product'], 'url' => rtrim($this->absolute((string) $review['path']), '/').'.md'] : null,
            ], (array) $column['reviews'])),
        ];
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
        $categories = Category::query()->with('translations')->where('status', PublicationStatus::Published)->whereNull('parent_id')->where('show_in_menus', true)->orderBy('sort_order')->orderBy('id')->get();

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
     * @return array{title: string, intro: string, groups: list<array{name: string, url: string, guide: array{title: string, url: string}|null, products: list<array{name: string, url: string, price: string|null}>}>}|null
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
            'guide' => $block['guide_title'] === null || $tab['guide_url'] === null ? null : ['title' => (string) $block['guide_title'], 'url' => $mirror(explode('#', (string) $tab['guide_url'])[0])],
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
     * The article at the foot of the home page (spec 087 design.md, "Teknik Föy"), whole: the page folds it, the mirror does not. Its
     * headings sit one level under the article's own heading, as on the page.
     *
     * @return array{title: string, body: string}|null
     */
    private function article(string $locale): ?array
    {
        $block = collect($this->home->blocks($locale) ?? [])->first(static fn (array $block): bool => ($block['type'] ?? null) === 'article');

        if (! is_array($block) || ! is_array($block['blocks'] ?? null)) {
            return null;
        }

        $blocks = array_map(static fn (mixed $part): mixed => is_array($part) && ($part['type'] ?? null) === 'heading' ? ['level' => (int) ($part['level'] ?? 2) + 1] + $part : $part, $block['blocks']);

        return ['title' => (string) ($block['title'] ?? ''), 'body' => BlocksMarkdown::render($blocks)];
    }

    /**
     * The blog shelf as the page shows it (spec 093 design.md, "Okuma Rafı"): its heading, the first sentence of the blog's
     * introduction, its posts and the way to the blog. A home page without the shelf still lists the newest posts.
     *
     * @return array{title: string, intro: ?string, posts: list<array{title: string, excerpt: ?string, url: string, date: ?string}>, all: ?string}|null
     */
    private function blog(string $locale): ?array
    {
        $block = collect($this->home->blocks($locale) ?? [])->first(static fn (array $block): bool => ($block['type'] ?? null) === 'blog');
        $posts = $this->posts->latest($locale, is_array($block) && is_array($block['posts'] ?? null) ? count($block['posts']) : self::LATEST_POSTS);

        if ($posts === []) {
            return null;
        }

        return [
            'title' => is_array($block) ? (string) ($block['title'] ?? __('store.blog.heading', [], $locale)) : (string) __('mirror_rich.latest_posts', [], $locale),
            'intro' => is_array($block) && is_string($block['intro'] ?? null) ? $block['intro'] : null,
            'posts' => array_map(fn (array $post): array => [
                'title' => $post['title'],
                'excerpt' => $post['excerpt'] === null ? null : $this->text->plain($post['excerpt']),
                'url' => rtrim($this->absolute($post['url']), '/').'.md',
                'date' => $post['date']?->toDateString(),
            ], $posts),
            'all' => is_array($block) ? rtrim($this->absolute((string) parse_url((string) $block['all'], PHP_URL_PATH)), '/').'.md' : null,
        ];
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
