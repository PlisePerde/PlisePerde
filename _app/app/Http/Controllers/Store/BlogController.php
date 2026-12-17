<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Catalog\Listing\ForeignPageParameter;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Content\BlogCategoryPages;
use App\Services\Content\BlogPageTexts;
use App\Services\Content\PublishedPosts;
use App\Services\Content\RichTextOutline;
use App\Services\Routing\PagePaginator;
use App\Services\Routing\StorePages;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\PagedAlternates;
use App\Services\Seo\RouteAlternates;
use App\Services\Seo\RouteSeoDefaults;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\GeneralSettings;
use App\Settings\SearchSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The blog index at /blog/: published posts that are ready in the visitor's language, cornerstone guides first, then newest first, paged
 * under the page parameter name of the language (URL-42): `?sayfa=2` has its own canonical, `?sayfa=1` goes to the bare address and a
 * page past the last one is a 404 (URL-45). The page size is `blog.per_page`. Above the list stand the introduction, the cornerstone
 * guides and the categories; a topic link of the old kind (`?konu=`) goes to the category page (ADR-0803). A search shows every match on
 * one page that is not indexed.
 */
final readonly class BlogController
{
    public function __construct(private PublishedPosts $posts, private StorePages $pages, private SeoMetaResolver $seo, private ListingParams $listingParams, private JsonLdBuilder $jsonLd, private RouteAlternates $routes, private PagedAlternates $pagedAlternates, private GeneralSettings $general, private RouteSeoDefaults $defaults, private ForeignPageParameter $foreignPage, private BlogCategoryPages $categories, private BlogPageTexts $texts) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $locale = app()->getLocale();

        if (($stray = $this->foreignPage->redirect($request, $locale)) instanceof RedirectResponse) {
            return $stray;
        }

        $base = $this->pages->url('blog');
        $topic = $this->query($request, 'blog.topic_parameter', $locale);
        $search = $this->query($request, 'blog.search_parameter', $locale);

        if ($topic !== '') {
            return redirect($this->categoryAddress($topic, $locale) ?? $base, 301);
        }

        if ($search !== '') {
            return $this->filtered($base, $search, $locale);
        }

        $name = $this->listingParams->name('page', $locale);
        $raw = $request->query($name);
        $perPage = config()->integer('blog.per_page');

        if ($raw !== null && (! is_string($raw) || ! ctype_digit($raw) || (int) $raw <= 1)) {
            return redirect($base, 301);
        }

        $page = $raw === null ? 1 : (int) $raw;
        $total = $this->posts->listedCount($locale);
        abort_if($page > max(1, (int) ceil($total / $perPage)), 404);

        $paginator = new PagePaginator($this->posts->page($locale, $page, $perPage), $total, $perPage, $page, ['path' => $base, 'pageName' => $name]);

        $canonical = $this->routes->canonical('blog', $locale).($page === 1 ? '' : '?'.$name.'='.$page);
        $default = $this->defaults->for(SeoTarget::ROUTE_BLOG_INDEX, $locale);
        $title = $default['title'];
        $site = rtrim($this->general->site_url, '/');
        $startHere = $this->posts->cornerstones($locale);
        // What the page shows, in the order it shows it: the "start here" guides above the first page of the list.
        $shown = $page === 1 ? [...$startHere, ...$paginator->items()] : $paginator->items();
        $listed = array_values(array_map(static fn (array $item): array => ['name' => (string) $item['title'], 'url' => $site.$item['url'], 'date' => $item['date']?->toAtomString()], $shown));
        $before = $page === 1 ? 0 : ($page - 1) * $perPage + count($startHere);
        $alternates = $this->routes->indexable('blog', $locale) ? $this->routes->all('blog') : [];

        if ($page > 1) {
            $alternates = $this->pagedAlternates->apply($alternates, fn (string $code): ?string => $this->posts->listedCount($code) > ($page - 1) * $perPage ? $this->listingParams->name('page', $code).'='.$page : null);
        }

        $texts = $this->texts->for($locale);

        return view('store.blog', [
            ...$this->tools($base, $this->categories->cards($locale), '', $locale),
            'intro' => $texts['intro'] ?? (string) __('store.blog.intro'),
            'startHere' => $page === 1 ? $startHere : [],
            'categoryCards' => $this->categories->cards($locale),
            'trust' => $texts['trust_text'] === null ? null : ['title' => $texts['trust_title'], 'text' => $texts['trust_text']],
            'next' => $this->texts->nextStep($locale),
            // The guide below the list is read once, on the first page (ADR-0824).
            'lowerText' => $page === 1 && $texts['lower_text'] !== null ? RichTextOutline::of($texts['lower_text']) : null,
            'items' => $paginator->items(),
            'paginator' => $paginator,
            'firstUrl' => $base,
            'canonical' => $canonical,
            'alternates' => $alternates,
            'jsonLd' => $this->jsonLd->blogIndex($title, (string) $default['description'], $canonical, $locale, $this->jsonLd->trail($locale, $title, $canonical), $listed, $before),
            'seo' => $this->seo->resolve(SeoTarget::route(SeoTarget::ROUTE_BLOG_INDEX), $locale, $default['page_type'], $default['title'], $default['description'], page: $page),
        ]);
    }

    private function query(Request $request, string $key, string $locale): string
    {
        $value = $request->query((string) __($key, [], $locale));

        return is_string($value) ? trim(mb_substr($value, 0, app(SearchSettings::class)->max_query_length)) : '';
    }

    /**
     * The address of the category page an old topic link names (`?konu=genel`), or null when no visible category has that address.
     */
    private function categoryAddress(string $topic, string $locale): ?string
    {
        foreach ($this->categories->cards($locale) as $card) {
            if (basename(rtrim($card['path'], '/')) === $topic) {
                return $card['path'];
            }
        }

        return null;
    }

    /**
     * A search shows every match on one page. The page is not indexed: its posts are listed by the index itself.
     */
    private function filtered(string $base, string $search, string $locale): View
    {
        $default = $this->defaults->for(SeoTarget::ROUTE_BLOG_INDEX, $locale);

        return view('store.blog', [
            ...$this->tools($base, $this->categories->cards($locale), $search, $locale),
            'intro' => $this->texts->for($locale)['intro'] ?? (string) __('store.blog.intro'),
            'startHere' => [],
            'categoryCards' => $this->categories->cards($locale),
            'trust' => null,
            'next' => null,
            'items' => $this->posts->matching($locale, $search),
            'paginator' => null,
            'firstUrl' => $base,
            'canonical' => $this->routes->canonical('blog', $locale),
            'alternates' => [],
            'jsonLd' => null,
            'seo' => null,
            'robots' => 'noindex, follow',
            'description' => $default['description'],
        ]);
    }

    /**
     * The search box and the links to the category pages above the list.
     *
     * @param  list<array{name: string, title: string, summary: string|null, url: string, path: string, count: int}>  $categories
     * @return array{search: string, searchName: string, searchAction: string, topics: list<array{label: string, url: string, current: bool}>, isFiltered: bool}
     */
    private function tools(string $base, array $categories, string $search, string $locale): array
    {
        $links = array_map(static fn (array $card): array => ['label' => $card['name'], 'url' => $card['path'], 'current' => false], $categories);

        return ['search' => $search, 'searchName' => (string) __('blog.search_parameter', [], $locale), 'searchAction' => $base, 'topics' => $links, 'isFiltered' => $search !== ''];
    }
}
