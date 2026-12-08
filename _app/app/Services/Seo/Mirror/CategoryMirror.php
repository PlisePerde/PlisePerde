<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Pricing\StartingPrice;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\ProductText;
use App\Settings\AppearanceSettings;
use App\ValueObjects\SeoTarget;

/**
 * The category mirror: at most one page of products (`appearance.products_per_page`), only indexable ones (AI-08), each linking
 * its mirror when it answers and its page otherwise, with the starting price the page shows.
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
    ) {}

    /**
     * @param  \Closure(string, bool): string  $linkTo  the address of a slug: its mirror when the second argument says it has one
     */
    public function render(Category $category, string $locale, string $canonical, \Closure $linkTo): string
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
            'products' => $listed,
            'faq' => $this->seo->faqOf($this->seo->row(SeoTarget::of($category), $locale)),
        ]);
    }
}
