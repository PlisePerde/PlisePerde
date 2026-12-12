<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Catalog\Listing\ForeignPageParameter;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Content\PublishedPosts;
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
 * The blog index at /blog/: published posts that are ready in the visitor's language, newest first, paged under the page
 * parameter name of the language (URL-42): `?sayfa=2` has its own canonical, `?sayfa=1` goes to the bare address and a page past the
 * last one is a 404 (URL-45). The page size is `blog.per_page`.
 */
final readonly class BlogController
{
    public function __construct(private PublishedPosts $posts, private StorePages $pages, private SeoMetaResolver $seo, private ListingParams $listingParams, private JsonLdBuilder $jsonLd, private RouteAlternates $routes, private PagedAlternates $pagedAlternates, private GeneralSettings $general, private RouteSeoDefaults $defaults, private ForeignPageParameter $foreignPage) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $locale = app()->getLocale();

        if (($stray = $this->foreignPage->redirect($request, $locale)) instanceof RedirectResponse) {
            return $stray;
        }

        $base = $this->pages->url('blog');
        $topics = $this->posts->topics($locale);
        $topic = $this->query($request, 'blog.topic_parameter', $locale);
        $search = $this->query($request, 'blog.search_parameter', $locale);

        if (isset($topics[$topic]) || $search !== '') {
            return $this->filtered($base, $topics, isset($topics[$topic]) ? $topic : null, $search, $locale);
        }

        $name = $this->listingParams->name('page', $locale);
        $raw = $request->query($name);
        $perPage = config()->integer('blog.per_page');

        if ($raw !== null && (! is_string($raw) || ! ctype_digit($raw) || (int) $raw <= 1)) {
            return redirect($base, 301);
        }

        $page = $raw === null ? 1 : (int) $raw;
        $total = $this->posts->count($locale);
        abort_if($page > max(1, (int) ceil($total / $perPage)), 404);

        $paginator = new PagePaginator($this->posts->page($locale, $page, $perPage), $total, $perPage, $page, ['path' => $base, 'pageName' => $name]);

        $canonical = $this->routes->canonical('blog', $locale).($page === 1 ? '' : '?'.$name.'='.$page);
        $default = $this->defaults->for(SeoTarget::ROUTE_BLOG_INDEX, $locale);
        $title = $default['title'];
        $site = rtrim($this->general->site_url, '/');
        $listed = array_values(array_map(static fn (array $item): array => ['name' => (string) $item['title'], 'url' => $site.$item['url']], $paginator->items()));
        $alternates = $this->routes->indexable('blog', $locale) ? $this->routes->all('blog') : [];

        if ($page > 1) {
            $alternates = $this->pagedAlternates->apply($alternates, fn (string $code): ?string => $this->posts->count($code) > ($page - 1) * $perPage ? $this->listingParams->name('page', $code).'='.$page : null);
        }

        return view('store.blog', [
            ...$this->tools($base, $topics, null, '', $locale),
            'items' => $paginator->items(),
            'paginator' => $paginator,
            'firstUrl' => $base,
            'canonical' => $canonical,
            'alternates' => $alternates,
            'jsonLd' => $this->jsonLd->category($title, (string) $default['description'], $canonical, $locale, $this->jsonLd->trail($locale, $title, $canonical), $listed, ($page - 1) * $perPage),
            'seo' => $this->seo->resolve(SeoTarget::route(SeoTarget::ROUTE_BLOG_INDEX), $locale, $default['page_type'], $default['title'], $default['description'], page: $page),
        ]);
    }

    private function query(Request $request, string $key, string $locale): string
    {
        $value = $request->query((string) __($key, [], $locale));

        return is_string($value) ? trim(mb_substr($value, 0, app(SearchSettings::class)->max_query_length)) : '';
    }

    /**
     * A topic or a search shows every match on one page. The page is not indexed: its posts are listed by the index itself.
     *
     * @param  array<string, string>  $topics
     */
    private function filtered(string $base, array $topics, ?string $topic, string $search, string $locale): View
    {
        $default = $this->defaults->for(SeoTarget::ROUTE_BLOG_INDEX, $locale);

        return view('store.blog', [
            ...$this->tools($base, $topics, $topic, $search, $locale),
            'items' => $this->posts->matching($locale, $topic, $search),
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
     * The search box and the topic links above the list.
     *
     * @param  array<string, string>  $topics
     * @return array{search: string, searchName: string, searchAction: string, topics: list<array{label: string, url: string, current: bool}>, isFiltered: bool}
     */
    private function tools(string $base, array $topics, ?string $topic, string $search, string $locale): array
    {
        $name = (string) __('blog.topic_parameter', [], $locale);
        $links = [];

        foreach ($topics as $slug => $label) {
            $links[] = ['label' => $label, 'url' => $base.'?'.$name.'='.$slug, 'current' => $slug === $topic];
        }

        return ['search' => $search, 'searchName' => (string) __('blog.search_parameter', [], $locale), 'searchAction' => $base, 'topics' => $links, 'isFiltered' => $topic !== null || $search !== ''];
    }
}
