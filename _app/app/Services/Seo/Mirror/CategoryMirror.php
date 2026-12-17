<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Catalog\CategoryAncestors;
use App\Services\Content\RichTextOutline;
use App\Services\Pricing\StartingPrice;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\RelatedLinks;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\ProductText;
use App\Settings\AppearanceSettings;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;

/**
 * The category mirror: at most one page of products (`appearance.products_per_page`), only indexable ones (AI-08), each linking
 * its mirror when it answers and its page otherwise, with the starting price the page shows, then the text under the list as Markdown.
 */
final readonly class CategoryMirror
{
    public function __construct(
        private MirrorRenderer $renderer,
        private AppearanceSettings $appearance,
        private ContentAlternates $alternates,
        private SeoMetaResolver $seo,
        private StartingPrice $prices,
        private ProductMirror $productMirror,
        private ProductText $text,
        private RelatedLinks $related,
        private RichTextMarkdown $markdown,
        private GeneralSettings $general,
        private ContentUrl $urls,
    ) {}

    /**
     * @param  \Closure(string, bool): string  $linkTo  the address of a slug: its mirror when the second argument says it has one
     * @param  list<array{name: string, url: string}>  $contextual  the related pages of the category (ADR-0789)
     */
    public function render(Category $category, string $locale, string $canonical, \Closure $linkTo, array $contextual = []): string
    {
        $limit = max(1, $this->appearance->products_per_page);
        $products = $category->products()->with('translations')->where('status', PublicationStatus::Published)->orderByPivot('sort_order')->inCatalogOrder()->get();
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
                'url' => $linkTo($slug, $this->seo->row(SeoTarget::of($product), $locale)?->markdown_mirror_enabled !== false),
                'price' => $breakdown instanceof PriceBreakdown ? $this->productMirror->price($product, $breakdown, $locale) : null,
            ];

            if (count($listed) === $limit) {
                break;
            }
        }

        return $this->renderer->render('category', $locale, [
            'name' => (string) $category->translated('name', $locale),
            'description' => $this->text->plain($category->translated('description', $locale)),
            'canonical' => $canonical,
            'trail' => $this->trail($category, $locale),
            'facts' => [],
            'products' => $listed,
            // The guide reads as on the page: its own heading, the text's headings one level below it (spec 096, G2).
            'guideTitle' => (string) __('store.category_guide', ['name' => (string) $category->translated('name', $locale)]),
            'body' => filled($lower = $category->translated('lower_text', $locale)) ? $this->markdown->convert(RichTextOutline::of($lower)['html'], $this->general->site_url) : '',
            'others' => array_values(array_filter(array_map(fn (array $link): array => ['name' => $link['name'], 'url' => $linkTo($link['slug'], true)], $this->related->categories($locale)), static fn (array $link): bool => $link['url'] !== $canonical && $link['name'] !== (string) $category->translated('name', $locale))),
            'faq' => $this->seo->faqOf($this->seo->row(SeoTarget::of($category), $locale)),
            'contextual' => $contextual,
        ]);
    }

    /**
     * The path above the category title: the home page, the parent categories, the category.
     */
    private function trail(Category $category, string $locale): string
    {
        $steps = ['['.$this->general->brand_name.']('.$this->urls->absolute('', $locale).')'];

        foreach (app(CategoryAncestors::class)->of($category, $locale) as $parent) {
            $steps[] = '['.$parent['name'].']('.$parent['url'].')';
        }

        $steps[] = (string) $category->translated('name', $locale);

        return implode(' › ', $steps);
    }
}
