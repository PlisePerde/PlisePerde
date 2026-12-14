<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Enums\PublicationStatus;
use App\Models\PageTranslation;
use App\Services\Content\BrandPages;
use App\Services\Content\ContentBlockData;
use App\Services\Content\PageBlocks;
use App\Services\Routing\ContentUrl;
use App\Services\Search\SearchProductCards;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\BreadcrumbMenus;
use App\Services\Store\ContentVersions;
use App\Services\Store\ListingCards;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;

/**
 * One brand page, served one level below the root (`/marka/fenetre/`, `/en/brand/fenetre/`; ADR-0777): the brand's text and its
 * published products. The slug registry still holds the address, so the editor, hreflang and sitemap work as for any page; the
 * same slug at the root is refused by PageController. A brand that is not published and ready in the language is a real 404.
 */
final readonly class BrandController
{
    public function __construct(private ContentUrl $urls, private BrandPages $brands, private ContentVersions $versions, private SeoMetaResolver $seo, private ContentBlockData $blockData, private ContentAlternates $alternates, private JsonLdBuilder $jsonLd, private SearchProductCards $products, private ListingCards $cards, private MarkdownMirror $mirror) {}

    public function __invoke(string $slug): View
    {
        $locale = app()->getLocale();
        $found = $this->brands->pageFor($slug, $locale);
        abort_if($found === null, 404);
        ['page' => $page, 'brand' => $brand] = $found;
        abort_if($page->status === PublicationStatus::Archived, 410);
        $this->versions->refuse($page, $locale);
        $translation = $page->translation($locale);
        abort_unless($page->status === PublicationStatus::Published && $translation instanceof PageTranslation && $translation->is_ready, 404);

        $url = $this->urls->brandAbsolute($slug, $locale);
        $hub = $this->brands->hubCrumb($locale);
        $trail = $this->jsonLd->trail($locale, $translation->title, $url, $hub === null ? [] : [$hub]);
        $blocks = (array) ($translation->content_blocks['blocks'] ?? []);
        $seo = $this->seo->resolve(SeoTarget::of($page), $locale, 'page', $translation->title, [$translation->summary, PageBlocks::bodyText($blocks)]);
        $items = $this->products->for($this->brands->productIds($brand), $locale);
        $questions = [...PageBlocks::faqItems(['blocks' => $blocks]), ...$seo->faq];

        return view('store.brand', [
            'relatedSourceId' => $page->id,
            'title' => $translation->title,
            'summary' => $translation->summary,
            'blocks' => $this->blockData->fill($blocks, $locale),
            'faq' => $seo->faq,
            'cards' => array_map(fn ($item): array => $this->cards->card($item, false), $items),
            'others' => $this->brands->others($brand, $locale),
            'hub' => $hub,
            'productsHeading' => (string) __('store.brands.products', ['brand' => $brand->name, 'count' => count($items)]),
            'canonical' => $url,
            'alternates' => $this->alternates->for($page, $locale),
            'seo' => $seo,
            'markdownUrl' => $this->mirror->hasBrand($slug, $locale) ? $this->mirror->brandUrl($slug, $locale) : null,
            'breadcrumbs' => app(BreadcrumbMenus::class)->attach($this->jsonLd->crumbs($trail), 1, $hub === null ? [] : $this->brands->cards($locale), (string) parse_url($url, PHP_URL_PATH)),
            'jsonLd' => $this->jsonLd->brand($translation->title, $translation->summary, $url, $locale, $trail, $brand->name, $hub, array_map(static fn ($item): array => ['name' => $item->name, 'url' => $item->url], $items), $questions),
        ]);
    }
}
