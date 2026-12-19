<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\CorporatePageKey;
use App\Enums\InfoPageKey;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Slug;
use App\Services\Cache\PublicContentStamp;
use App\Services\Legal\LegalGroupMembers;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\Freshness\ContentFingerprint;
use App\Services\Seo\Freshness\ContentFreshnessTracker;
use App\Services\Video\VideoHall;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Per-language sitemap trees (ADR-0780): the default language answers at the root (`/sitemap.xml`, `/sitemap-products.xml`), every other language
 * under its code (`/en/sitemap.xml`, `/en/sitemap-products.xml`), and an index lists only the files of its own language. Sitemap index and per-type sitemaps. Only addresses that answer 200, are indexable, are their own canonical, are
 * not a redirect source and are switched into the sitemap are listed (SR-04, SR-05), with an honest `lastmod` (SR-07) and the
 * hreflang set of the page head (SR-06). An empty file is neither listed nor served (SR-26). `pages` holds the home page, the
 * fixed indexable pages and CMS pages (SR-03); the legal documents are the `contracts` and `policies` types (ADR-0782).
 *
 * @phpstan-type Entry array{loc: string, label: string, lastmod: string|null, alternates: array<string, string>, images: list<string>, videos?: list<array<string, mixed>>}
 * @phpstan-type SitemapFile array{locale: string, type: string, page: int}
 */
final readonly class SitemapBuilder
{
    public const array TYPES = ['pages', 'categories', 'products', 'blog', 'blog-categories', 'systems', 'comparisons', 'service-regions', 'usage-areas', 'services', 'brands', 'montages', 'catalogs', 'corporate', 'contracts', 'policies', 'images', 'videos'];

    /** The picture sitemap lists addresses again that their own type file lists; the HTML site map must not repeat them. */
    public const string IMAGES = 'images';

    /** The video sitemap lists the video page again with its videos (spec 110); the HTML site map must not repeat it either. */
    public const string VIDEOS = 'videos';

    private const int CHUNK = 500;

    public function __construct(
        private SeoSettings $seo,
        private GeneralSettings $general,
        private ContentUrl $urls,
        private ContentAlternates $alternates,
        private SeoMetaResolver $resolver,
        private SitemapPageEntries $pageEntries,
        private ContentFingerprint $fingerprints,
        private ContentFreshnessTracker $freshness,
        private SitemapPictures $pictures,
        private PublicContentStamp $stamp,
        private Locales $locales,
        private VideoHall $videoHall,
    ) {}

    /**
     * The languages that have a sitemap: indexable ones that are also switched on, because a switched-off language answers 404.
     *
     * @return list<string>
     */
    public function languages(): array
    {
        return array_values(array_intersect($this->seo->indexable_locales, $this->locales->codes()));
    }

    /**
     * Whether the file exists: an indexable language, a known type and a part that has at least one address.
     */
    public function isKnown(string $locale, string $type, int $page = 1): bool
    {
        return $this->hasLanguage($locale) && in_array($type, self::TYPES, true) && $page >= 1 && $page <= $this->pageCount($locale, $type);
    }

    /**
     * Files a type is split into: a file holds at most `seo.sitemap.max_urls` addresses, which keeps it under both protocol
     * limits (50,000 addresses and 50 MB, SR-19); 0 when the type has nothing to list.
     */
    public function pageCount(string $locale, string $type): int
    {
        return (int) ceil(count($this->entries($locale, $type)) / config()->integer('seo.sitemap.max_urls'));
    }

    public function hasLanguage(string $locale): bool
    {
        return in_array($locale, $this->languages(), true);
    }

    /**
     * @return list<SitemapFile> every file of one language, or of all languages when none is given
     */
    public function files(?string $locale = null): array
    {
        $files = [];

        foreach ($locale === null ? $this->languages() : [$locale] as $language) {
            foreach (self::TYPES as $type) {
                for ($page = 1; $page <= $this->pageCount($language, $type); $page++) {
                    $files[] = ['locale' => $language, 'type' => $type, 'page' => $page];
                }
            }
        }

        return $files;
    }

    /**
     * The index of one language: its non-empty files with the newest `lastmod` of their addresses (SR-26).
     *
     * @return array{body: string, modified: CarbonInterface|null}
     */
    public function index(string $locale): array
    {
        $base = rtrim($this->general->site_url, '/');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".$this->stylesheet($locale).'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        $newest = null;

        foreach ($this->hasLanguage($locale) ? $this->files($locale) : [] as $file) {
            $latest = $this->latest($this->slice($file['locale'], $file['type'], $file['page']));
            $newest = $latest instanceof CarbonInterface && (! $newest instanceof CarbonInterface || $latest->greaterThan($newest)) ? $latest : $newest;
            $xml .= '<sitemap><loc>'.e($base.$this->path($file['locale'], $file['type'], $file['page'])).'</loc>'.($latest instanceof CarbonInterface ? '<lastmod>'.$latest->toIso8601String().'</lastmod>' : '').'</sitemap>'."\n";
        }

        return ['body' => $xml.'</sitemapindex>'."\n", 'modified' => $newest];
    }

    /**
     * Every address of one language in the order of the HTML site map's groups (one source for both, ADR-0780).
     *
     * @return array<string, list<Entry>> type => entries, empty types left out
     */
    public function groups(string $locale): array
    {
        $groups = [];

        foreach (array_diff(self::TYPES, [self::IMAGES, self::VIDEOS]) as $type) {
            $entries = $this->entries($locale, $type);

            if ($entries !== []) {
                $groups[$type] = $entries;
            }
        }

        return $groups;
    }

    /**
     * @return array{body: string, modified: CarbonInterface|null}
     */
    public function urlset(string $locale, string $type, int $page = 1): array
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".$this->stylesheet($locale).'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">'."\n";
        $entries = $this->slice($locale, $type, $page);

        foreach ($entries as $entry) {
            $xml .= '<url><loc>'.e($entry['loc']).'</loc>';

            if ($entry['lastmod'] !== null) {
                $xml .= '<lastmod>'.e($entry['lastmod']).'</lastmod>';
            }

            foreach ($entry['alternates'] as $hreflang => $href) {
                $xml .= '<xhtml:link rel="alternate" hreflang="'.e($hreflang).'" href="'.e($href).'"/>';
            }

            foreach ($type === self::IMAGES ? $entry['images'] : array_slice($entry['images'], 0, config()->integer('seo.sitemap.max_images_per_url')) as $image) {
                $xml .= '<image:image><image:loc>'.e($image).'</image:loc></image:image>';
            }

            foreach ($type === self::VIDEOS ? ($entry['videos'] ?? []) : [] as $video) {
                $xml .= $this->videoNode($video);
            }

            $xml .= '</url>'."\n";
        }

        $xml .= '</urlset>'."\n";

        // SR-19: a file over the protocol's byte limit is reported, so max_urls is lowered before search engines reject the file.
        if (strlen($xml) > config()->integer('seo.sitemap.max_bytes')) {
            report(new \RuntimeException('Sitemap file '.$this->path($locale, $type, $page).' is larger than seo.sitemap.max_bytes.'));
        }

        return ['body' => $xml, 'modified' => $this->latest($entries)];
    }

    /**
     * The address of the language's XSL stylesheet (ADR-0783), relative so it loads from whichever host serves the file.
     */
    public function stylesheetPath(string $locale): string
    {
        return ($locale === config()->string('store_pages.default_locale') ? '' : '/'.$locale).'/sitemap.xsl';
    }

    private function stylesheet(string $locale): string
    {
        return '<?xml-stylesheet type="text/xsl" href="'.e($this->stylesheetPath($locale)).'"?>'."\n";
    }

    private function path(string $locale, string $type, int $page): string
    {
        return ($locale === config()->string('store_pages.default_locale') ? '' : '/'.$locale).'/sitemap-'.$type.($page === 1 ? '' : '-'.$page).'.xml';
    }

    /**
     * @return list<Entry>
     */
    private function slice(string $locale, string $type, int $page): array
    {
        $size = config()->integer('seo.sitemap.max_urls');

        return array_slice($this->entries($locale, $type), ($page - 1) * $size, $size);
    }

    /**
     * @param  list<Entry>  $entries
     */
    private function latest(array $entries): ?CarbonInterface
    {
        $dates = array_values(array_filter(array_column($entries, 'lastmod'), is_string(...)));

        return $dates === [] ? null : Carbon::parse(max($dates));
    }

    /**
     * Every address of a type in a language, read once per content version.
     *
     * @return list<Entry>
     */
    private function entries(string $locale, string $type): array
    {
        $key = 'sitemap-entries:v3:'.$locale.':'.$type.':'.hash('xxh3', $this->stamp->value());

        /** @var list<Entry> $entries */
        $entries = Cache::remember($key, config()->integer('seo.documents.ttl_seconds'), fn (): array => $this->withoutRedirects($this->freshRows(fn (): array => match ($type) {
            'pages' => [...$this->pageEntries->fixed($locale), ...$this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereNotIn('kind', [...Page::SYSTEM_KINDS, ...Page::COMPARISON_KINDS, ...Page::SERVICE_REGION_KINDS, ...Page::USAGE_AREA_KINDS, ...Page::SERVICE_OFFERING_KINDS, ...Page::BRAND_KINDS, ...Page::BLOG_CATEGORY_KINDS, ...Page::MOUNTING_KINDS, ...Page::CATALOG_KINDS, ...Page::CORPORATE_KINDS])->with('translations')), ...$this->pagesOf($locale, LegalGroupMembers::idsOf($this->corporateKeys('corporate_hub.sitemap_pages')))],
            'corporate' => [...$this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::CORPORATE_KINDS)->whereNotIn('id', [...LegalGroupMembers::idsOf($this->corporateKeys('corporate_hub.sitemap_pages')), ...LegalGroupMembers::idsOf(LegalGroupMembers::pageKeys())])->with('translations')), ...$this->pageEntries->corporate($locale)],
            'contracts' => [...$this->pageEntries->legal($locale, 'contracts'), ...$this->pagesOf($locale, LegalGroupMembers::pageIdsOf('contracts'))],
            'policies' => [...$this->pageEntries->legal($locale, 'policies'), ...$this->pagesOf($locale, LegalGroupMembers::pageIdsOf('policies')), ...$this->pageEntries->routes(config()->array('legal.groups.policies.sitemap_routes', []), $locale)],
            'usage-areas' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::USAGE_AREA_KINDS)->with('translations')),
            'catalogs' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::CATALOG_KINDS)->with('translations')),
            'montages' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::MOUNTING_KINDS)->with('translations')),
            'brands' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::BRAND_KINDS)->with('translations')),
            'services' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::SERVICE_OFFERING_KINDS)->with('translations')),
            'service-regions' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::SERVICE_REGION_KINDS)->with('translations')),
            'comparisons' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::COMPARISON_KINDS)->with('translations')),
            'systems' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::SYSTEM_KINDS)->with('translations')),
            'categories' => $this->content($locale, 'category_id', Category::query()->where('status', PublicationStatus::Published)->with(['translations', 'media'])),
            'products' => $this->content($locale, 'product_id', Product::query()->where('status', PublicationStatus::Published)->with(['translations', 'media'])),
            'blog' => $this->content($locale, 'post_id', Post::query()->where('status', PublicationStatus::Published)->with(['translations', 'media'])),
            'blog-categories' => $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('kind', Page::BLOG_CATEGORY_KINDS)->with('translations')),
            self::IMAGES => $this->withImages($locale),
            self::VIDEOS => $this->withVideos($locale),
            default => [],
        })));

        return $entries;
    }

    /**
     * The picture sitemap (`/sitemap-images.xml`): every address of the other types that carries pictures, each with its pictures, so a search
     * engine can index the pictures on their own. The addresses are the ones their own type file lists, so the same rules (indexable, own canonical,
     * not redirected) already hold.
     *
     * @return list<Entry>
     */
    private function withImages(string $locale): array
    {
        $entries = [];

        foreach (array_diff(self::TYPES, [self::IMAGES, self::VIDEOS]) as $type) {
            foreach ($this->entries($locale, $type) as $entry) {
                if ($entry['images'] !== []) {
                    $entries[$entry['loc']] = $entry;
                }
            }
        }

        return array_values($entries);
    }

    /**
     * The video sitemap (`/sitemap-videos.xml`, spec 110): the video page's own entry, listed by the pages file, with one `video:video` for
     * every published video of the language. A video needs a cover to be listed; without one it stays out of this file.
     *
     * @return list<Entry>
     */
    private function withVideos(string $locale): array
    {
        $videos = array_values(array_filter($this->videoHall->for($locale), static fn (array $video): bool => $video['coverUrl'] !== null));
        $page = Page::query()->whereHas('info', static fn (Builder $query) => $query->where('info_key', InfoPageKey::Videos->value))->first();
        $slug = $page instanceof Page ? Slug::query()->where('page_id', $page->id)->where('locale', $locale)->value('slug') : null;

        if ($videos === [] || ! $page instanceof Page || ! is_string($slug)) {
            return [];
        }

        $loc = $this->urls->pageAbsolute($page, $slug, $locale);

        foreach ($this->entries($locale, 'pages') as $entry) {
            if ($entry['loc'] === $loc) {
                return [[...$entry, 'images' => [], 'videos' => $videos]];
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $video  VideoHall item
     */
    private function videoNode(array $video): string
    {
        $text = static fn (string $value, int $limit): string => e(mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? ''), 0, $limit));
        $xml = '<video:video><video:thumbnail_loc>'.e((string) $video['coverUrl']).'</video:thumbnail_loc><video:title>'.$text((string) $video['title'], 100).'</video:title>'
            .'<video:description>'.$text((string) ($video['description'] ?? $video['title']), 2048).'</video:description>';
        $xml .= $video['file'] !== null ? '<video:content_loc>'.e((string) $video['file']).'</video:content_loc>' : '<video:player_loc>'.e((string) $video['embed']).'</video:player_loc>';

        if (is_int($video['seconds']) && $video['seconds'] > 0) {
            $xml .= '<video:duration>'.min($video['seconds'], 28800).'</video:duration>';
        }

        if (is_string($video['published'])) {
            $xml .= '<video:publication_date>'.e($video['published']).'</video:publication_date>';
        }

        return $xml.'</video:video>';
    }

    /**
     * A file is built from the stored SEO rows, never from rows an earlier request of a long-lived process kept.
     *
     * @param  \Closure(): list<Entry>  $build
     * @return list<Entry>
     */
    private function freshRows(\Closure $build): array
    {
        $this->resolver->flush();

        return $build();
    }

    /**
     * Published pages picked by id, for a type file that takes in pages of another kind: the corporate pages listed in `sitemap-pages.xml`
     * (`corporate_hub.sitemap_pages`) and the content pages of a legal group (`legal.groups.{group}.pages`, ADR-0827).
     *
     * @param  list<int>  $ids
     * @return list<Entry>
     */
    private function pagesOf(string $locale, array $ids): array
    {
        return $ids === [] ? [] : $this->content($locale, 'page_id', Page::query()->where('status', PublicationStatus::Published)->whereIn('id', $ids)->with('translations'));
    }

    /**
     * @return list<CorporatePageKey>
     */
    private function corporateKeys(string $setting): array
    {
        return array_values(array_map(static fn (mixed $key): CorporatePageKey => CorporatePageKey::from((string) $key), config()->array($setting)));
    }

    /**
     * @template TModel of Category|Page|Post|Product
     *
     * @param  Builder<TModel>  $query
     * @return list<Entry>
     */
    private function content(string $locale, string $column, Builder $query): array
    {
        $entries = [];

        $query->chunkById(self::CHUNK, function ($models) use ($locale, $column, &$entries): void {
            // One slug query per chunk, not one per row.
            $allSlugs = Slug::query()->whereIn($column, $models->modelKeys())->get(['slug', 'locale', $column])->groupBy($column);
            $this->resolver->prime($models);

            foreach ($models as $model) {
                $slugs = $allSlugs->get($model->getKey(), collect())->pluck('slug', 'locale');
                $own = $slugs->get($locale);

                if (! is_string($own) || ! $this->alternates->ready($model, $locale)) {
                    continue;
                }

                $target = SeoTarget::of($model);
                $loc = $model instanceof Page ? $this->urls->pageAbsolute($model, $own, $locale) : $this->urls->absolute($own, $locale);
                $canonical = $this->resolver->canonicalOf($target, $locale);

                if ($this->resolver->row($target, $locale)?->include_in_sitemap === false || ($canonical !== null && $canonical !== $loc)) {
                    continue;
                }

                $updated = $model->getAttribute('updated_at');
                $modified = $this->freshness->observe($target->column === 'category_id' ? 'category' : substr($target->column, 0, -3), (string) $model->getKey(), $locale, $this->fingerprints->of($model, $locale), $updated instanceof CarbonInterface ? $updated : null, $loc);
                $entries[] = ['loc' => $loc, 'lastmod' => $modified->toIso8601String(), 'label' => (string) $model->translated($model instanceof Page || $model instanceof Post ? 'title' : 'name', $locale), 'alternates' => $this->alternates->for($model, $locale, $slugs), 'images' => $this->pictures->of($model, $locale, $model instanceof Page ? $model->translation($locale)?->content_blocks : null, $this->resolver->row($target, $locale)?->og_media_id)];
            }
        });

        return $entries;
    }

    /**
     * An address that now redirects elsewhere is not listed (SR-05).
     *
     * @param  list<Entry>  $entries
     * @return list<Entry>
     */
    private function withoutRedirects(array $entries): array
    {
        $paths = array_map(static fn (array $entry): string => (string) parse_url($entry['loc'], PHP_URL_PATH), $entries);
        $redirected = [];

        foreach (array_chunk($paths, self::CHUNK) as $chunk) {
            $redirected += array_flip(Redirect::query()->active()->whereIn('source_path', $chunk)->pluck('source_path')->all());
        }

        return array_values(array_filter($entries, static fn (array $entry): bool => ! isset($redirected[(string) parse_url($entry['loc'], PHP_URL_PATH)])));
    }
}
