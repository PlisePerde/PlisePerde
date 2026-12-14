<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Enums\PublicationStatus;
use App\Models\PageTranslation;
use App\Services\Catalog\Listing\ForeignPageParameter;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Content\BlogCategoryPages;
use App\Services\Content\BlogPageTexts;
use App\Services\Content\ContentBlockData;
use App\Services\Content\PageBlocks;
use App\Services\Content\PublishedPosts;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\PagePaginator;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\PagedAlternates;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\BreadcrumbMenus;
use App\Services\Store\ContentVersions;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * One blog category page, served one level below the root (`/kategori/genel/`, `/en/category/general/`; ADR-0803): the category's text
 * and the posts it holds, paged under the page parameter name of the language (`?sayfa=2` has its own canonical, `?sayfa=1` goes to the
 * bare address, a page past the last one is a 404). A category that is not published and ready in the language, or holds no published
 * post there, is a real 404.
 */
final readonly class BlogCategoryController
{
    public function __construct(private GeneralSettings $general, private ContentUrl $urls, private BlogCategoryPages $categories, private PublishedPosts $posts, private BlogPageTexts $texts, private ContentVersions $versions, private SeoMetaResolver $seo, private ContentBlockData $blockData, private ContentAlternates $alternates, private PagedAlternates $pagedAlternates, private ListingParams $listingParams, private ForeignPageParameter $foreignPage, private JsonLdBuilder $jsonLd, private MarkdownMirror $mirror) {}

    public function __invoke(Request $request, string $slug): View|RedirectResponse
    {
        $locale = app()->getLocale();

        if (($stray = $this->foreignPage->redirect($request, $locale)) instanceof RedirectResponse) {
            return $stray;
        }

        $found = $this->categories->pageFor($slug, $locale);
        abort_if($found === null, 404);
        ['page' => $page, 'category' => $category] = $found;
        abort_if($page->status === PublicationStatus::Archived, 410);
        $this->versions->refuse($page, $locale);
        $translation = $page->translation($locale);
        abort_unless($page->status === PublicationStatus::Published && $translation instanceof PageTranslation && $translation->is_ready, 404);

        $ids = $this->categories->postIds($category, $locale);
        abort_if($ids === [], 404);

        $name = $this->listingParams->name('page', $locale);
        $raw = $request->query($name);
        $perPage = config()->integer('blog.per_page');

        if ($raw !== null && (! is_string($raw) || ! ctype_digit($raw) || (int) $raw <= 1)) {
            return redirect($this->urls->blogCategoryPath($slug, $locale), 301);
        }

        $number = $raw === null ? 1 : (int) $raw;
        abort_if($number > max(1, (int) ceil(count($ids) / $perPage)), 404);

        $base = $this->urls->blogCategoryAbsolute($slug, $locale);
        $items = $this->posts->ofIds($ids, $locale, $number, $perPage);
        $paginator = new PagePaginator($items, count($ids), $perPage, $number, ['path' => $this->urls->blogCategoryPath($slug, $locale), 'pageName' => $name]);
        $canonical = $base.($number === 1 ? '' : '?'.$name.'='.$number);
        $blog = $this->categories->blogCrumb($locale);
        $trail = $this->jsonLd->trail($locale, $translation->title, $base, [$blog]);
        $blocks = (array) ($translation->content_blocks['blocks'] ?? []);
        $seo = $this->seo->resolve(SeoTarget::of($page), $locale, 'page', $translation->title, [$translation->summary, PageBlocks::bodyText($blocks)], page: $number);
        $alternates = $this->alternates->for($page, $locale);

        if ($number > 1) {
            $alternates = $this->pagedAlternates->apply($alternates, fn (string $code): ?string => $this->categories->postCount($category, $code) > ($number - 1) * $perPage ? $this->listingParams->name('page', $code).'='.$number : null);
        }

        return view('store.blog-category', [
            'title' => $translation->title,
            'summary' => $translation->summary,
            'blocks' => $this->blockData->fill($blocks, $locale),
            'items' => $items,
            'paginator' => $paginator,
            'firstUrl' => $this->urls->blogCategoryPath($slug, $locale),
            'categoryCards' => $this->categories->cards($locale),
            'currentPath' => $this->urls->blogCategoryPath($slug, $locale),
            'searchAction' => $blog['url'],
            'searchName' => (string) __('blog.search_parameter', [], $locale),
            'blog' => $blog,
            'next' => $this->texts->nextStep($locale),
            'canonical' => $canonical,
            'alternates' => $alternates,
            'seo' => $seo,
            'markdownUrl' => $this->mirror->hasBlogCategory($slug, $locale) ? $this->mirror->blogCategoryUrl($slug, $locale) : null,
            'breadcrumbs' => app(BreadcrumbMenus::class)->attach($this->jsonLd->crumbs($trail), 1, $this->categories->cards($locale), (string) parse_url($base, PHP_URL_PATH)),
            'jsonLd' => $this->jsonLd->blogCategory($translation->title, $translation->summary, $canonical, $locale, $this->jsonLd->trail($locale, $translation->title, $canonical, [$blog]), $blog, array_map(fn (array $post): array => ['name' => $post['title'], 'url' => rtrim($this->general->site_url, '/').$post['url']], $items), ($number - 1) * $perPage),
        ]);
    }
}
