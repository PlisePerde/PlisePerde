<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\ContentTypePage;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Catalog\CategoryAncestors;
use App\Services\Catalog\Listing\ForeignPageParameter;
use App\Services\Catalog\Listing\ListingCategory;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Catalog\Listing\ListingSeo;
use App\Services\Catalog\Listing\ListingService;
use App\Services\Catalog\Listing\ListingState;
use App\Services\Content\RichText;
use App\Services\Content\RichTextOutline;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\PagedAlternates;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\BreadcrumbMenus;
use App\Services\Store\ContentVersions;
use App\Services\Store\StoreMenu;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A category address: the published category, its listing state from the query, the SEO rules of docs/05-storefront/listing-filters.md §6
 * (?page=1 goes to the plain address with 301, a page past the end is 404) and the Livewire listing inside the shared layout.
 */
final readonly class CategoryListing implements ContentTypePage
{
    public function __construct(
        private ContentUrl $urls,
        private ListingParams $listingParams,
        private ListingSeo $seo,
        private ListingService $listing,
        private ContentAlternates $alternates,
        private MarkdownMirror $mirror,
        private SeoMetaResolver $seoMeta,
        private JsonLdBuilder $jsonLd,
        private GeneralSettings $general,
        private ListingCategory $categories,
        private PagedAlternates $pagedAlternates,
        private CategoryAncestors $ancestors,
        private ForeignPageParameter $foreignPage,
    ) {}

    public function show(Slug $slug, string $locale, Request $request): View|RedirectResponse
    {
        if (($stray = $this->foreignPage->redirect($request, $locale)) instanceof RedirectResponse) {
            return $stray;
        }

        $id = (int) $slug->category_id;
        $category = $this->categories->find($id);

        abort_if($category->status === PublicationStatus::Archived, 410);
        app(ContentVersions::class)->refuse($category, $locale);
        abort_unless($category->status === PublicationStatus::Published && $category->isPublishedIn($locale), 404);

        $path = $this->urls->path($slug->slug, $locale);
        $canonicalUrl = $this->urls->absolute($slug->slug, $locale);
        $raw = $this->listingParams->rawFromQuery($request->query(), $locale);
        $state = $this->listingParams->state($raw, $locale);

        if ($raw['page'] !== '' && $state->page === 1) {
            return $this->withoutPage($request, $path, $locale);
        }

        if ($this->listingParams->hasReversedPriceRange($raw)) {
            return $this->withOrderedPrices($request, $path, $state, $locale);
        }

        $result = $this->listing->result($category, $locale, $state);

        if ($state->page > 1) {
            abort_if($state->page > $result['last_page'], 404);
        }

        $name = (string) $category->translated('name', $locale);
        $translatedDescription = $category->translated('description', $locale);
        $description = is_string($translatedDescription) && RichText::plain($translatedDescription) !== '' ? RichText::plain($translatedDescription) : null;
        $parents = $this->ancestors->of($category, $locale);
        $trail = $this->jsonLd->trail($locale, $name, $canonicalUrl, $parents);
        $items = array_map(fn (ListingItem $item): array => ['name' => $item->name, 'url' => rtrim($this->general->site_url, '/').$item->url], $result['items']);

        // The hreflang set and the head ask for this category's SEO row once per language: read them together.
        $this->seoMeta->prime([$category]);

        $target = SeoTarget::of($category);
        $seo = $this->seoMeta->resolve($target, $locale, 'category', $name, $description, $this->seo->robots($state), $state->page);
        $alternates = $this->alternates->for($category, $locale);

        if ($state->page > 1) {
            $alternates = $this->pagedAlternates->apply($alternates, fn (string $code): ?string => $this->listing->result($category, $code, new ListingState(page: $state->page))['last_page'] >= $state->page
                ? http_build_query($this->listingParams->query(new ListingState(page: $state->page), $code))
                : null);
        }

        // A filtered or sorted address is a view of the category: its only structured data of its own is the breadcrumb (listing-filters.md §6).
        $isPlainView = ! $state->hasFilters() && $state->isDefaultSort();
        $pageUrl = $this->seo->canonical($canonicalUrl, $state, $locale);
        // The questions belong to the first page of the category, shown and marked up together (SD-04, SD-52).
        $faq = $state->page === 1 && ! str_contains($seo->robots, 'noindex') ? $seo->faq : [];

        return view('store.category', [
            'alternates' => $alternates,
            'faq' => $faq,
            'categoryId' => $id,
            'basePath' => $path,
            'name' => $name,
            'description' => $description,
            'canonical' => $this->seo->canonical($canonicalUrl, $state, $locale),
            'seo' => $seo,
            'breadcrumbs' => $this->withParentMenus($this->jsonLd->crumbs($trail), $parents, $locale, (string) parse_url($canonicalUrl, PHP_URL_PATH)),
            // Both belong to the plain first page of the category.
            'subcategories' => $state->page === 1 && $isPlainView ? app(StoreMenu::class)->childrenOf($id, $locale) : [],
            // The lower text reads as a guide: headings one level down with anchors, a contents list and the reading time (spec 096, G2).
            'lowerText' => $state->page === 1 && $isPlainView && filled($lower = $category->translated('lower_text', $locale)) ? RichTextOutline::of($lower) : null,
            'jsonLd' => $isPlainView
                ? $this->jsonLd->category($name, $description, $pageUrl, $locale, $this->jsonLd->trail($locale, $name, $pageUrl, $this->ancestors->of($category, $locale)), $items, ($state->page - 1) * $result['per_page'], $faq)
                : $this->jsonLd->breadcrumbPage($pageUrl, $locale, $this->jsonLd->trail($locale, $name, $pageUrl, $this->ancestors->of($category, $locale))),
            'markdownUrl' => $this->mirror->offers($category, $locale) ? $this->mirror->url($slug->slug, $locale) : null,
        ]);
    }

    /**
     * A price range typed the wrong way round is swapped, and the address is corrected to match what is shown.
     */
    private function withOrderedPrices(Request $request, string $path, ListingState $state, string $locale): RedirectResponse
    {
        $query = $request->query();

        foreach (['min' => $state->minMinor, 'max' => $state->maxMinor] as $key => $minor) {
            $query[$this->listingParams->name($key, $locale)] = (string) intdiv((int) $minor, config()->integer('pricing.minor_per_unit'));
        }

        return new RedirectResponse($request->getSchemeAndHttpHost().$path.'?'.http_build_query($query), 302);
    }

    private function withoutPage(Request $request, string $path, string $locale): RedirectResponse
    {
        $query = $request->query();
        unset($query[$this->listingParams->name('page', $locale)]);

        return new RedirectResponse($request->getSchemeAndHttpHost().$path.($query === [] ? '' : '?'.http_build_query($query)), 301);
    }

    /**
     * Each parent category of the trail opens the categories under it, the one the visitor is in marked.
     *
     * @param  list<array{label: string, url?: string}>  $crumbs
     * @param  list<array{id: int, name: string, url: string}>  $parents
     * @return list<array{label: string, url?: string, menu?: list<array{label: string, url: string, current: bool}>}>
     */
    private function withParentMenus(array $crumbs, array $parents, string $locale, string $currentPath): array
    {
        foreach ($parents as $position => $parent) {
            $crumbs = app(BreadcrumbMenus::class)->attach($crumbs, $position + 1, app(StoreMenu::class)->childrenOf($parent['id'], $locale), $currentPath);
        }

        return $crumbs;
    }
}
