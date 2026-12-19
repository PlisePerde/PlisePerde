<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Http\Controllers\Store\PageController;
use App\Models\BlogCategory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Models\User;
use App\Services\Cache\FailSoftCache;
use App\Services\Cache\PublicContentStamp;
use App\Services\Content\AuthorPages;
use App\Services\Content\BlogCategoryPages;
use App\Services\Content\BrandPages;
use App\Services\Content\FaqItems;
use App\Services\Content\LiveFacts;
use App\Services\Content\PageBlocks;
use App\Services\Content\PublishedPosts;
use App\Services\Content\RelatedLinks\RelatedLink;
use App\Services\Content\RelatedLinks\RelatedLinkSets;
use App\Services\Content\RichText;
use App\Services\Content\StorePageTexts;
use App\Services\Legal\LegalGroupMembers;
use App\Services\Legal\LegalPages;
use App\Services\Legal\LegalSectionHeadings;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Pricing\PriceDisplay;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Seo\Freshness\ContentFingerprint;
use App\Services\Seo\Freshness\ContentFreshnessTracker;
use App\Services\Seo\Mirror\AuthorMirror;
use App\Services\Seo\Mirror\BlogCategoryMirror;
use App\Services\Seo\Mirror\BlogIndexMirror;
use App\Services\Seo\Mirror\BrandMirror;
use App\Services\Seo\Mirror\CategoryMirror;
use App\Services\Seo\Mirror\HomeMirror;
use App\Services\Seo\Mirror\MirrorRenderer;
use App\Services\Seo\Mirror\PageListings;
use App\Services\Seo\Mirror\ProductMirror;
use App\Services\Seo\Mirror\RichTextMarkdown;
use App\Services\Seo\Mirror\StorePageMirror;
use App\Services\Seo\Mirror\UtilityPages;
use App\Services\Store\VersionHistory;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Markdown mirror of a published page (docs/07-seo-geo/ai-llm.md AI-01…AI-10): generated on request from Blade templates,
 * cached per content version and region, never written to disk. It carries only what the public page shows to a signed-out
 * visitor: no stock count, cost, group price, personal data or link to a page that is not public or is `noindex` (AI-08). Types:
 * product, category, CMS page, blog post, legal document and the home page (`/index.md`, Q-73). A `noindex` page has no mirror
 * and the editor can switch one page's mirror off in the SEO panel (AI-04).
 *
 * @phpstan-type Mirror array{body: string, canonical: string, modified: CarbonInterface, noindex?: bool}
 */
final readonly class MarkdownMirror
{
    private const string VERSION_HISTORY = 'version_history';

    /** The home page's mirror path is `/index.md` and `/{locale}/index.md`; no content can take this name (Q-73). */
    public const string HOME_SLUG = 'index';

    public function __construct(
        private SeoSettings $seo,
        private GeneralSettings $general,
        private ContentUrl $urls,
        private SeoMetaResolver $resolver,
        private ContentAlternates $alternates,
        private LegalPages $legal,
        private ProductMirror $products,
        private CategoryMirror $categories,
        private MirrorRenderer $renderer,
        private RelatedLinks $related,
        private ContentFingerprint $fingerprints,
        private ContentFreshnessTracker $freshness,
        private SitemapPageEntries $fixedPages,
        private PublicContentStamp $stamp,
        private FaqItems $faqs,
        private HomeMirror $homes,
        private AuthorMirror $authorMirror,
        private AuthorPages $authorPages,
        private RouteAlternates $routes,
        private BrandPages $brandPages,
        private BrandMirror $brands,
        private BlogCategoryPages $blogCategoryPages,
        private BlogCategoryMirror $blogCategories,
        private BlogIndexMirror $blog,
        private StorePageMirror $storePages,
        private UtilityPages $utility,
        private Locales $locales,
        private PageListings $listings,
        private LegalSectionHeadings $legalHeadings,
        private LegalGroupMembers $legalGroups,
    ) {}

    /**
     * @return Mirror|null null when there is no public mirror (AI-04)
     */
    public function for(string $slug, string $locale): ?array
    {
        if (! $this->seo->markdown_mirrors_enabled) {
            return null;
        }

        if ($slug === self::HOME_SLUG) {
            return $this->homeVisible($locale) ? $this->home($locale) : null;
        }

        $legalCode = $this->legalCode($slug, $locale);

        if ($legalCode !== null) {
            return $this->legalDocument($legalCode, $slug, $locale);
        }

        $fixed = $this->fixedPage($slug, $locale);

        if ($fixed !== null) {
            return $this->storePage($fixed, $locale);
        }

        $utility = $this->utility->find($slug, $locale);

        if ($utility !== null) {
            return $this->utilityPage($utility, $locale);
        }

        $model = $this->content($slug, $locale);

        if (! $model instanceof Model || ! $this->visible($model, $locale)) {
            return null;
        }

        $canonical = $this->urls->absolute($slug, $locale);
        $type = match (true) {
            $model instanceof Product => 'product',
            $model instanceof Category => 'category',
            $model instanceof Page => 'page',
            default => 'post',
        };
        $contextual = $this->contextualLinks($type, (int) $model->getKey(), $locale);
        $body = $this->cached($type, (int) $model->getKey(), $locale, fn (): string => match (true) {
            $model instanceof Product => $this->products->render($model, $locale, $canonical, $contextual),
            $model instanceof Category => $this->categories->render($model, $locale, $canonical, fn (string $target, bool $mirrored): string => $mirrored ? $this->url($target, $locale) : $this->urls->absolute($target, $locale), $contextual),
            default => $this->article($model, $locale, $canonical, $slug, $contextual),
        }, ($model instanceof Product ? $this->products->questionContext($model->id) : '').json_encode($contextual, JSON_THROW_ON_ERROR));
        $updated = $model->getAttribute('updated_at');
        $modified = $this->freshness->observe($type, (string) $model->getKey(), $locale, $this->fingerprints->of($model, $locale), $updated instanceof CarbonInterface ? $updated : null);

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    /**
     * The mirror of a brand page, one level below the root (`/marka/fenetre.md`, ADR-0777).
     *
     * @return Mirror|null
     */
    public function forBrand(string $slug, string $locale): ?array
    {
        $found = $this->brandOf($slug, $locale);

        if ($found === null) {
            return null;
        }

        ['page' => $page, 'brand' => $brand] = $found;
        $canonical = $this->urls->brandAbsolute($slug, $locale);
        $body = $this->cached('brand', (int) $page->id, $locale, fn (): string => $this->brands->render($page, $brand, $locale, $canonical, fn (string $target): string => $this->addressOf($target, $locale), fn (string $target): string => $this->brandAddressOf($target, $locale)));
        $modified = $this->freshness->observe('page', (string) $page->id, $locale, $this->fingerprints->of($page, $locale), $page->getAttribute('updated_at') instanceof CarbonInterface ? $page->getAttribute('updated_at') : null);

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    /**
     * The mirror of a blog author's page, one level below the root (`/yazar/{slug or publicId}.md`, ICR-17, ADR-0830).
     *
     * @return Mirror|null
     */
    public function forAuthor(string $key, string $locale): ?array
    {
        $author = $this->authorOf($this->authorPages->find($key, $locale), $locale);

        if ($author === null) {
            return null;
        }

        $canonical = $this->authorPages->url($author, $locale);
        $body = $this->cached('author', $author->id, $locale, fn (): string => $this->authorMirror->render($author, $locale, $canonical));
        $modified = $this->freshness->observe('route', 'author:'.$author->id, $locale, $this->fingerprints->hash([$this->authorPages->nameOf($author, $locale), $body]), null);

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    public function hasAuthor(User $author, string $locale): bool
    {
        return $this->authorOf($author, $locale) !== null;
    }

    /**
     * Where the mirror of an author's old address (the public id, where the author now has an address word) has gone; null when the
     * address is current or names no author.
     */
    public function movedAuthorUrl(string $key, string $locale): ?string
    {
        $author = $this->authorOf($this->authorPages->find($key, $locale), $locale);

        return $author !== null && $key !== $this->authorPages->keyOf($author, $locale) ? rtrim($this->authorPages->path($author, $locale), '/').'.md' : null;
    }

    public function authorUrl(User $author, string $locale): string
    {
        return rtrim($this->authorPages->url($author, $locale), '/').'.md';
    }

    /**
     * An author with a published post in the language, while the blog is indexable here and the mirror is not switched off.
     */
    private function authorOf(?User $author, string $locale): ?User
    {
        if (! $this->seo->markdown_mirrors_enabled) {
            return null;
        }

        $target = SeoTarget::route(SeoTarget::ROUTE_BLOG_INDEX);

        return $author instanceof User && $this->resolver->allowsIndexing($target, $locale) && $this->resolver->row($target, $locale)?->markdown_mirror_enabled !== false && $this->authorPages->hasPosts($author->id, $locale) ? $author : null;
    }

    public function hasBrand(string $slug, string $locale): bool
    {
        return $this->brandOf($slug, $locale) !== null;
    }

    public function brandUrl(string $slug, string $locale): string
    {
        return rtrim($this->urls->brandAbsolute($slug, $locale), '/').'.md';
    }

    /**
     * The mirror of a blog category page, one level below the root (`/kategori/genel.md`, ADR-0803).
     *
     * @return Mirror|null
     */
    public function forBlogCategory(string $slug, string $locale): ?array
    {
        $found = $this->blogCategoryOf($slug, $locale);

        if ($found === null) {
            return null;
        }

        ['page' => $page, 'category' => $category] = $found;
        $canonical = $this->urls->blogCategoryAbsolute($slug, $locale);
        $body = $this->cached('blog-category', (int) $page->id, $locale, fn (): string => $this->blogCategories->render($page, $category, $locale, $canonical, fn (string $target): string => $this->addressOf($target, $locale), fn (string $target): string => $this->blogCategoryAddressOf($target, $locale)));
        $modified = $this->freshness->observe('page', (string) $page->id, $locale, $this->fingerprints->hash([$this->fingerprints->of($page, $locale), $this->blogCategoryPages->postIds($category, $locale)]), $page->getAttribute('updated_at') instanceof CarbonInterface ? $page->getAttribute('updated_at') : null);

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    public function hasBlogCategory(string $slug, string $locale): bool
    {
        return $this->blogCategoryOf($slug, $locale) !== null;
    }

    public function blogCategoryUrl(string $slug, string $locale): string
    {
        return rtrim($this->urls->blogCategoryAbsolute($slug, $locale), '/').'.md';
    }

    /**
     * Whether the fixed storefront page (a `store_pages` key) has a mirror in the language: for the HTML page's alternate link.
     */
    public function hasPage(string $page, string $locale): bool
    {
        return $this->seo->markdown_mirrors_enabled && $this->pageVisible($page, $locale);
    }

    /**
     * The mirror address of a public helper page (cart, search, sign-in …) named by the last segment of its own address, for the
     * HTML page's `rel="alternate"` link; null for any other address or while mirrors are switched off.
     */
    public function utilityUrl(string $slug, string $locale): ?string
    {
        $id = $this->seo->markdown_mirrors_enabled ? $this->utility->find($slug, $locale) : null;

        return $id === null ? null : rtrim($this->utility->canonical($id, $locale), '/').'.md';
    }

    public function pageUrl(string $page, string $locale): string
    {
        return rtrim($this->routes->canonical($page, $locale), '/').'.md';
    }

    /**
     * Whether `for()` would answer, without building the body or its date: the HTML page only needs this to print its
     * `rel="alternate"` link.
     */
    public function has(string $slug, string $locale): bool
    {
        if (! $this->seo->markdown_mirrors_enabled) {
            return false;
        }

        if ($slug === self::HOME_SLUG) {
            return $this->homeVisible($locale);
        }

        $legalCode = $this->legalCode($slug, $locale);

        if ($legalCode !== null) {
            return $this->resolver->isIndexableLocale($locale) && $this->legal->find($legalCode, $locale) !== null;
        }

        $fixed = $this->fixedPage($slug, $locale);

        if ($fixed !== null) {
            return $this->pageVisible($fixed, $locale);
        }

        if ($this->utility->find($slug, $locale) !== null) {
            return true;
        }

        $model = $this->content($slug, $locale);

        return $model instanceof Model && $this->visible($model, $locale);
    }

    /**
     * The same answer for content the page controller already holds.
     */
    public function offers(Model $model, string $locale): bool
    {
        return $this->seo->markdown_mirrors_enabled && $this->visible($model, $locale);
    }

    public function url(string $slug, string $locale): string
    {
        return rtrim($this->urls->absolute($slug, $locale), '/').'.md';
    }

    private function content(string $slug, string $locale): ?Model
    {
        $entry = Slug::query()->where('locale', $locale)->where('slug', $slug)->first();

        return match (true) {
            ! $entry instanceof Slug => null,
            $entry->product_id !== null => Product::query()->find($entry->product_id),
            $entry->category_id !== null => Category::query()->find($entry->category_id),
            $entry->page_id !== null => Page::query()->whereNotIn('kind', [Page::KIND_BRAND, Page::KIND_BLOG_CATEGORY])->find($entry->page_id),
            $entry->post_id !== null => Post::query()->find($entry->post_id),
            default => null,
        };
    }

    /**
     * The `store_pages` key a root address names in the language, when that page has a mirror.
     */
    private function fixedPage(string $slug, string $locale): ?string
    {
        $pages = config()->array('store_pages.pages');

        foreach (config()->array('seo.mirror.store_pages') as $page) {
            if (($pages[$page]['slugs'][$locale] ?? null) === $slug) {
                return (string) $page;
            }
        }

        return null;
    }

    /**
     * A public helper page without personal data (AI-04): a `noindex` one's mirror is itself marked `noindex`; the favourites and the
     * comparison mirror also carry the guide below the page's tool (spec 101).
     *
     * @return Mirror
     */
    private function utilityPage(string $id, string $locale): array
    {
        $canonical = $this->utility->canonical($id, $locale);
        $related = [
            [(string) $this->general->brand_name, $this->has(self::HOME_SLUG, $locale) ? $this->url(self::HOME_SLUG, $locale) : $this->urls->absolute('', $locale)],
            [(string) __('contact_page.title', [], $locale), $this->hasPage('contact', $locale) ? $this->pageUrl('contact', $locale) : $this->routes->canonical('contact', $locale)],
            [(string) __('layout.sitemap.title', [], $locale), $this->hasPage('site-map', $locale) ? $this->pageUrl('site-map', $locale) : $this->routes->canonical('site-map', $locale)],
        ];
        $page = (string) config('seo.mirror.utility_pages.'.$id.'.page');
        $guide = in_array($page, StorePageTexts::PAGES, true) ? app(StorePageTexts::class)->article($page, $locale) : null;
        $content = match (true) {
            $id === self::VERSION_HISTORY => $this->releaseSections($locale),
            $guide !== null => [[$guide['title'], app(RichTextMarkdown::class)->convert($guide['html'], $this->general->site_url), []]],
            default => [],
        };
        $version = match (true) {
            $id === self::VERSION_HISTORY => app(VersionHistory::class)->fingerprint(),
            $guide !== null => app(StorePageTexts::class)->fingerprint($page, $locale),
            default => '',
        };
        $noindex = $this->utility->noindex($id);
        $body = $this->cached('utility-'.$id, 0, $locale, fn (): string => $this->storePages->utility($id, $locale, $canonical, $related, $content, ! $noindex), $version);
        $modified = $this->freshness->observe('route', 'utility-'.$id, $locale, $this->fingerprints->hash([$body]), Carbon::now());

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified, 'noindex' => $noindex];
    }

    /**
     * The releases the version history page lists, one section each, as the page shows them.
     *
     * @return list<array{0: string, 1: string|null, 2: list<string>}>
     */
    private function releaseSections(string $locale): array
    {
        $sections = [];

        foreach (app(VersionHistory::class)->releases($locale) as $release) {
            $changes = [];

            foreach ($release['changes'] as $change) {
                $changes[] = (string) __('version_history.types.'.$change['type'], [], $locale).': '.$change['text'].($change['link'] === null ? '' : ' ['.$change['link']['label'].']('.$this->addressOfPath($change['link']['url'], $locale).')');
            }

            $sections[] = [
                (string) __('version_history.version', ['version' => $release['version']], $locale).' · '.app(VersionHistory::class)->moment($release['released_at'], $locale, 'LL'),
                trim($release['title'].($release['summary'] !== '' ? "\n\n".$release['summary'] : '')),
                $changes,
            ];
        }

        return $sections;
    }

    private function pageVisible(string $page, string $locale): bool
    {
        if (! in_array($page, config()->array('seo.mirror.store_pages'), true) || ! in_array($locale, $this->locales->codes(), true) || ! $this->routes->indexable($page, $locale)) {
            return false;
        }

        return $page !== 'blog' || $this->resolver->row(SeoTarget::route(SeoTarget::ROUTE_BLOG_INDEX), $locale)?->markdown_mirror_enabled !== false;
    }

    /**
     * @return Mirror|null
     */
    private function storePage(string $page, string $locale): ?array
    {
        if (! $this->pageVisible($page, $locale)) {
            return null;
        }

        $canonical = $this->routes->canonical($page, $locale);
        $body = $this->cached('page-'.$page, 0, $locale, fn (): string => match ($page) {
            'blog' => $this->blog->render($locale, $canonical, fn (string $target): string => $this->addressOf($target, $locale), fn (string $target): string => $this->blogCategoryAddressOf($target, $locale)),
            'contact' => $this->storePages->contact($locale, $canonical, $this->routes->canonical('appointment.request', $locale)),
            'appointment.request' => $this->storePages->appointment($locale, $canonical),
            default => $this->storePages->siteMap($locale, $canonical, fn (string $path): string => $this->addressOfPath($path, $locale)),
        });
        $modified = $this->freshness->observe('route', $page, $locale, $this->fingerprints->hash([$body]), Carbon::now());

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    /**
     * The mirror's address of a root slug when it answers, the page's own address otherwise: a mirror never links a dead end.
     */
    private function addressOf(string $slug, string $locale): string
    {
        return $this->has($slug, $locale) ? $this->url($slug, $locale) : $this->urls->absolute($slug, $locale);
    }

    /**
     * The same for a path of the site (the HTML site map lists paths): the home page, a root address or a brand page.
     */
    private function addressOfPath(string $path, string $locale): string
    {
        $segments = array_values(array_filter(explode('/', $path), static fn (string $part): bool => $part !== ''));

        if ($segments !== [] && $segments[0] === $locale && $locale !== config()->string('store_pages.default_locale')) {
            array_shift($segments);
        }

        return match (true) {
            $segments === [] => $this->has(self::HOME_SLUG, $locale) ? $this->url(self::HOME_SLUG, $locale) : $this->urls->absolute('', $locale),
            count($segments) === 1 => $this->addressOf($segments[0], $locale),
            count($segments) === 2 && $segments[0] === (config('urls.brand_segments')[$locale] ?? null) => $this->brandAddressOf($segments[1], $locale),
            count($segments) === 2 && $segments[0] === (config('urls.blog_category_segments')[$locale] ?? null) => $this->blogCategoryAddressOf($segments[1], $locale),
            default => rtrim($this->general->site_url, '/').$path,
        };
    }

    private function blogCategoryAddressOf(string $slug, string $locale): string
    {
        return $this->hasBlogCategory($slug, $locale) ? $this->blogCategoryUrl($slug, $locale) : $this->urls->blogCategoryAbsolute($slug, $locale);
    }

    /**
     * @return array{page: Page, category: BlogCategory}|null a blog category page that is published, ready, holds a post, is indexable and not switched off
     */
    private function blogCategoryOf(string $slug, string $locale): ?array
    {
        if (! $this->seo->markdown_mirrors_enabled) {
            return null;
        }

        $found = $this->blogCategoryPages->pageFor($slug, $locale);

        return $found !== null && $this->visible($found['page'], $locale) ? $found : null;
    }

    private function brandAddressOf(string $slug, string $locale): string
    {
        return $this->hasBrand($slug, $locale) ? $this->brandUrl($slug, $locale) : $this->urls->brandAbsolute($slug, $locale);
    }

    /**
     * @return array{page: Page, brand: Brand}|null a brand page that is published, ready, indexable and not switched off
     */
    private function brandOf(string $slug, string $locale): ?array
    {
        if (! $this->seo->markdown_mirrors_enabled) {
            return null;
        }

        $found = $this->brandPages->pageFor($slug, $locale);

        return $found !== null && $this->visible($found['page'], $locale) ? $found : null;
    }

    private function homeVisible(string $locale): bool
    {
        $target = SeoTarget::route(SeoTarget::ROUTE_HOME);

        return $this->resolver->allowsIndexing($target, $locale) && $this->resolver->row($target, $locale)?->markdown_mirror_enabled !== false;
    }

    /**
     * Published, indexable in this language and not switched off in the SEO panel (AI-04, AI-08).
     */
    private function visible(Model $model, string $locale): bool
    {
        return $this->alternates->ready($model, $locale) && $this->resolver->row(SeoTarget::of($model), $locale)?->markdown_mirror_enabled !== false;
    }

    /**
     * The related pages the engine chose for this page (ADR-0789, AI-34), each with its mirror address when the target has one.
     *
     * @return list<array{name: string, url: string}>
     */
    private function contextualLinks(string $type, int $id, string $locale): array
    {
        return array_map(fn (RelatedLink $link): array => ['name' => $link->name, 'url' => $this->addressOfPath($link->url, $locale)], app(RelatedLinkSets::class)->for($type, $id, $locale));
    }

    /**
     * @param  list<array{name: string, url: string}>  $links
     * @return list<array{name: string, url: string}>
     */
    private function withoutRepeats(array $links): array
    {
        $seen = [];

        return array_values(array_filter($links, static function (array $link) use (&$seen): bool {
            $new = ! isset($seen[$link['url']]);
            $seen[$link['url']] = true;

            return $new;
        }));
    }

    /**
     * A CMS page or a blog post with its text from the block document.
     *
     * @param  list<array{name: string, url: string}>  $contextual
     */
    private function article(Model $model, string $locale, string $canonical, string $slug, array $contextual = []): string
    {
        assert($model instanceof Page || $model instanceof Post);

        return $this->renderer->inLocale($locale, function () use ($model, $locale, $canonical, $slug, $contextual): string {
            $translation = $model->translation($locale);
            $summary = $translation?->getAttribute($model instanceof Page ? 'summary' : 'excerpt');
            // The tokens of the text (`{year}`, `{size_step}` …) read as on the page (LiveFacts).
            $liveFacts = app(LiveFacts::class);
            $summary = is_string($summary) ? $liveFacts->fill($summary, $locale) : $summary;
            $blocks = $liveFacts->fillAll((array) ($translation?->getAttribute('content_blocks')['blocks'] ?? []), $locale);
            $facts = [];

            if ($model instanceof Post) {
                $clock = app(ShopClock::class);
                $facts = array_filter([
                    (string) __('mirror_content.author') => app(PublishedPosts::class)->byline($locale),
                    (string) __('mirror_content.published') => $model->published_at === null ? '' : $clock->displayDate($model->published_at),
                    (string) __('mirror.updated') => $model->content_updated_at === null ? '' : $clock->displayDate($model->content_updated_at),
                ], static fn (string $value): bool => $value !== '');
            }

            $body = BlocksMarkdown::render(BlocksMarkdown::withoutFaq($blocks));
            $trail = $model instanceof Post ? '['.$this->general->brand_name.']('.$this->urls->absolute('', $locale).') › ['.__('store.blog.title', [], $locale).']('.$this->addressOfPath(app(StorePages::class)->path('blog', $locale), $locale).') › '.(string) $translation?->getAttribute('title') : '';

            // What the page lists below its text (the cards of a hub, the places around a region) comes from the page's own view data.
            if ($model instanceof Page && $translation instanceof PageTranslation) {
                $viewData = app(PageController::class)->viewData($model, $translation, $slug, $locale);
                $listings = $this->listings->markdown($viewData, $locale, fn (string $path): string => $this->addressOfPath($path, $locale));
                // The gallery, the models page and the prices page show their figures first and their text below them as a guide under
                // its own heading (ADR-0824, spec 102, spec 103); the mirror keeps that order.
                $guide = $viewData['galleryGuide'] ?? $viewData['infoGuide'] ?? null;
                $body = is_array($guide)
                    ? trim($listings."\n\n## ".MarkdownEscape::inline((string) $guide['title'])."\n\n".BlocksMarkdown::render(BlocksMarkdown::lowered(BlocksMarkdown::withoutFaq($blocks))))
                    // The reviews page shows its scale, rules and ledger above its guide (spec 109); the mirror keeps that order.
                    : (is_array($viewData['info']['ledger'] ?? null) ? trim($listings."\n\n".$body) : trim($body."\n\n".$listings));
                // The path the visitor sees above the title, one line: the same items, in the same order (the page's breadcrumb).
                $trail = implode(' › ', array_map(fn (array $crumb): string => isset($crumb['url']) ? '['.$crumb['label'].']('.$this->addressOfPath($crumb['url'], $locale).')' : $crumb['label'], $viewData['breadcrumbs']));
            }

            return $this->renderer->render('article', $locale, [
                'title' => (string) $translation?->getAttribute('title'),
                'summary' => is_string($summary) && $summary !== '' ? trim((string) preg_replace('/\s+/u', ' ', $summary)) : null,
                'canonical' => $canonical,
                'trail' => $trail,
                'facts' => $facts,
                'body' => $body,
                'faq' => array_map(static fn (array $item): array => ['question' => $liveFacts->fill($item['question'], $locale), 'answer' => RichText::plain($liveFacts->fill($item['answer'], $locale))], [...PageBlocks::faqItems(['blocks' => $blocks]), ...$this->resolver->faqOf($this->resolver->row(SeoTarget::of($model), $locale)), ...($model instanceof Page ? $this->faqs->forPage($model->kind, $locale) : [])]),
                'related' => $this->withoutRepeats([...($model instanceof Post ? array_map(fn (array $link): array => ['name' => $link['name'], 'url' => $this->url($link['slug'], $locale)], $this->related->categories($locale)) : []), ...$contextual]),
            ]);
        });
    }

    /**
     * A legal document from its published version, with the version number and the date it took effect.
     *
     * @return Mirror|null
     */
    private function legalDocument(string $code, string $slug, string $locale): ?array
    {
        $page = $this->resolver->isIndexableLocale($locale) ? $this->legal->find($code, $locale) : null;

        if ($page === null) {
            return null;
        }

        $canonical = $this->urls->absolute($slug, $locale);
        // A group page (Sözleşmelerimiz, Politikalarımız) is its short text and the list of its documents: the first line repeats the title.
        $group = $this->legal->groupOpenedBy($code);
        $cards = $group === null ? [] : $this->legalGroups->cards($group, $locale);
        $text = $group === null ? $page['body'] : (string) preg_replace('/^[^\n<]+\n\n/u', '', $page['body']);
        $list = implode("\n", array_map(fn (array $card): string => '- ['.MarkdownEscape::inline($card['label']).']('.$this->addressOfPath($card['url'], $locale).')'.($card['description'] === '' ? '' : ': '.$card['description']), $cards));
        // The list keeps the heading the page shows above its cards.
        $list = $list === '' ? '' : '## '.MarkdownEscape::inline((string) __('store.legal.group_headings.'.$code, [], $locale))."\n\n".$list;
        $body = $this->cached('legal-'.$code, $page['version_no'], $locale, fn (): string => $this->renderer->inLocale($locale, fn (): string => $this->renderer->render('article', $locale, [
            'title' => (string) __('store.legal.documents.'.$code),
            'summary' => null,
            'canonical' => $canonical,
            'facts' => array_filter([
                (string) __('mirror.version') => (string) $page['version_no'],
                (string) __('mirror.effective_at') => $page['effective_at'] === null ? '' : app(ShopClock::class)->displayDate(Carbon::parse($page['effective_at'], 'UTC')),
            ], static fn (string $value): bool => $value !== ''),
            'body' => trim($this->legalHeadings->markdown($text, $this->general->site_url).($list === '' ? '' : "\n\n".$list)),
            'faq' => [],
            'related' => [],
        ])), $list);
        $modified = $this->freshness->observe('legal', $code, $locale, $this->fingerprints->hash([$page['version_no'], $page['body']]), $page['effective_at'] === null ? null : Carbon::parse($page['effective_at'], 'UTC'));

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    private function legalCode(string $slug, string $locale): ?string
    {
        /** @var array<string, array<string, string>> $pages */
        $pages = config('legal.pages');

        foreach ($pages as $code => $slugs) {
            if (($slugs[$locale] ?? null) === $slug) {
                return $code;
            }
        }

        return null;
    }

    /**
     * @return Mirror
     */
    private function home(string $locale): array
    {
        $canonical = $this->urls->absolute('', $locale);
        $body = $this->cached('home', 0, $locale, fn (): string => $this->homes->render($locale, $canonical));

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $this->fixedPages->homeModified($locale)];
    }

    /**
     * Kept per content version (any change of content, price, stock, rate or setting bumps it, AI-06) and per region, because the
     * shown price depends on the visitor's zone, currency and VAT display (AC-SEO-PRICE-01). The brand and address are part of
     * the key as they appear in every mirror.
     *
     * @param  \Closure(): string  $build
     * @param  string  $content  a digest of text the content stamp does not follow
     */
    private function cached(string $type, int $id, string $locale, \Closure $build, string $content = ''): string
    {
        $key = implode(':', ['md', $type, $id, $locale, hash('xxh3', $this->stamp->value().'|'.$this->general->brand_name.$this->general->site_url.$this->priceContext($type).$content)]);

        return (string) app(FailSoftCache::class)->remember($key, config()->integer('seo.documents.ttl_seconds'), $build);
    }

    private function priceContext(string $type): string
    {
        if (! in_array($type, ['product', 'category'], true)) {
            return '';
        }

        $display = app(PriceDisplay::class);
        $zone = $display->zone();

        return $zone === null ? '' : $zone->code_key.'|'.$display->currencyCode($zone).'|'.($display->includesTax($zone) ? 'gross' : 'net');
    }
}
