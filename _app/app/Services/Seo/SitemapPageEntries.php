<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Page;
use App\Services\Content\PublishedPosts;
use App\Services\Content\StorePageTexts;
use App\Services\Legal\LegalPages;
use App\Services\Seo\Freshness\ContentFingerprint;
use App\Services\Seo\Freshness\ContentFreshnessTracker;
use App\Services\Store\FooterPageLinks;
use App\Services\Store\StoreMenu;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The addresses of the `pages` sitemap that are not CMS pages: the home page, the fixed indexable pages and the legal documents.
 *
 * @phpstan-import-type Entry from SitemapBuilder
 */
final readonly class SitemapPageEntries
{
    private const int BLOG_FINGERPRINT_POSTS = 100;

    /** @var array<string, string> indexable store pages that are not footer links: page-map key => title translation key */
    private const array LABELS = ['version.history' => 'version_history.title', 'favorites' => 'store.favorites.title', 'compare' => 'product_compare.title', 'cookie.preferences' => 'store.cookies.preferences', 'privacy.request' => 'privacy_request.form.title'];

    public function __construct(
        private HomeAlternates $home,
        private RouteAlternates $routes,
        private SeoMetaResolver $resolver,
        private LegalPages $legal,
        private ContentFingerprint $fingerprints,
        private ContentFreshnessTracker $freshness,
        private StoreMenu $menu,
        private PublishedPosts $posts,
        private GeneralSettings $general,
        private SitemapPictures $pictures,
        private StorePageTexts $texts,
    ) {}

    /**
     * @return list<Entry>
     */
    public function fixed(string $locale): array
    {
        $entries = [];

        if ($this->listed(SeoTarget::ROUTE_HOME, $locale, $this->home->canonical($locale))) {
            $entries[] = $this->entry('home', $locale, $this->home->canonical($locale), $this->home->all(), $this->homeParts($locale), $this->general->brand_name, $this->homePictures($locale));
        }

        foreach (config()->array('seo.indexable_store_pages') as $page) {
            $entry = $this->routeEntry((string) $page, $locale);

            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * The store routes that belong to the corporate sitemap (`corporate_hub.sitemap_routes`, spec 090), such as the contact page.
     *
     * @return list<Entry>
     */
    public function corporate(string $locale): array
    {
        return $this->routes(config()->array('corporate_hub.sitemap_routes'), $locale);
    }

    /**
     * Fixed store routes listed in another type file: the contact page in the corporate one, the cookie preferences and the personal
     * data request in the policies one (`legal.groups.{group}.sitemap_routes`, ADR-0838).
     *
     * @param  array<array-key, mixed>  $pages  `store_pages.php` keys
     * @return list<Entry>
     */
    public function routes(array $pages, string $locale): array
    {
        $entries = [];

        foreach ($pages as $page) {
            $entry = $this->routeEntry((string) $page, $locale);

            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * @return Entry|null
     */
    private function routeEntry(string $page, string $locale): ?array
    {
        $loc = $this->routes->canonical($page, $locale);
        $listed = match (true) {
            $page === 'blog' => $this->listed(SeoTarget::ROUTE_BLOG_INDEX, $locale, $loc),
            in_array($page, SeoTarget::STORE_PAGES, true) => $this->listed(SeoTarget::STORE_PAGE_PREFIX.$page, $locale, $loc),
            default => $this->resolver->isIndexableLocale($locale),
        };
        $parts = match (true) {
            $page === 'blog' => [$this->posts->latest($locale, self::BLOG_FINGERPRINT_POSTS)],
            in_array($page, StorePageTexts::PAGES, true) => [$loc, $this->texts->fingerprint($page, $locale)],
            default => [$loc],
        };

        return $listed ? $this->entry($page, $locale, $loc, $this->routes->all($page), $parts, (string) __(FooterPageLinks::FIXED[$page] ?? self::LABELS[$page], [], $locale)) : null;
    }

    /**
     * When the home page's indexed content last changed: the same date the sitemap prints and the home mirror answers (CRW-18).
     */
    public function homeModified(string $locale): CarbonInterface
    {
        return $this->freshness->observe('route', 'home', $locale, $this->fingerprints->hash($this->homeParts($locale)), Carbon::now());
    }

    /**
     * @return list<Entry>
     */
    public function legal(string $locale, string $group): array
    {
        return array_map(static fn (array $entry): array => [...$entry, 'images' => []], $this->legal->sitemapEntries($locale, $group));
    }

    private function listed(string $route, string $locale, string $loc): bool
    {
        $target = SeoTarget::route($route);
        $canonical = $this->resolver->canonicalOf($target, $locale);

        return $this->resolver->allowsIndexing($target, $locale)
            && $this->resolver->row($target, $locale)?->include_in_sitemap !== false
            && ($canonical === null || $canonical === $loc);
    }

    /**
     * The pictures the home page shows (slides, tiles, image blocks).
     *
     * @return list<string>
     */
    private function homePictures(string $locale): array
    {
        $page = Page::query()->where('kind', Page::KIND_HOME)->first();

        return $page === null ? [] : $this->pictures->of($page, $locale, $page->translation($locale)?->content_blocks, $this->resolver->row(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale)?->og_media_id);
    }

    /**
     * @return list<mixed>
     */
    private function homeParts(string $locale): array
    {
        $page = Page::query()->where('kind', Page::KIND_HOME)->first();

        return [
            $this->general->brand_slogan[$locale] ?? null,
            $page?->translation($locale)?->getAttribute('content_blocks'),
            $this->menu->categories(),
            $this->fingerprints->seoPart($this->resolver->row(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale)),
        ];
    }

    /**
     * @param  array<string, string>  $alternates
     * @param  list<mixed>  $parts
     * @param  list<string>  $images
     * @return Entry
     */
    private function entry(string $key, string $locale, string $loc, array $alternates, array $parts, string $label, array $images = []): array
    {
        $modified = $this->freshness->observe('route', $key, $locale, $this->fingerprints->hash($parts), Carbon::now(), $loc);

        return ['loc' => $loc, 'label' => $label, 'lastmod' => $modified->toIso8601String(), 'alternates' => $alternates, 'images' => $images];
    }
}
