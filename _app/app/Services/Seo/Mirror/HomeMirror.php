<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Content\PublishedPosts;
use App\Services\Pricing\StartingPrice;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\LlmsHeader;
use App\Services\Seo\RelatedLinks;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\HomeCampaign;
use App\Services\Store\ProductText;
use App\Settings\GeneralSettings;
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
            'steps' => array_values((array) trans('mirror_rich.order_steps', [], $locale)),
            'categories' => $this->categories($locale),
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

    private function summary(string $locale): ?string
    {
        $text = $this->seo->row(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale)?->meta_description;

        return is_string($text) && trim($text) !== '' ? trim((string) preg_replace('/\s+/u', ' ', $text)) : null;
    }

    /**
     * @return list<array{name: string, description: string|null, url: string}>
     */
    private function categories(string $locale): array
    {
        $categories = Category::query()->with('translations')->where('status', PublicationStatus::Published)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get();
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
