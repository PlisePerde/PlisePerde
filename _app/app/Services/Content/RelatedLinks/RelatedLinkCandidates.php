<?php

declare(strict_types=1);

namespace App\Services\Content\RelatedLinks;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\Settings\GeneralSettings;

/**
 * The pages a related link may point to in one language (ADR-0789): published, ready, indexable, with an address in that language.
 * The pool is built once per language, shared through the cache until a page, address or language changes, and kept for the process; `flush` empties the process copy (tests, long-running commands).
 *
 * @phpstan-type Candidate array{type: string, id: int, group: string, name: string, summary: string, slug: string, url: string, absoluteUrl: string}
 */
final class RelatedLinkCandidates
{
    private const array COLUMNS = ['product' => 'product_id', 'category' => 'category_id', 'page' => 'page_id', 'post' => 'post_id'];

    /** @var array<string, list<array{type: string, id: int, group: string, name: string, summary: string, slug: string, url: string, absoluteUrl: string}>> */
    private static array $pool = [];

    public function __construct(private readonly ContentAlternates $alternates, private readonly ContentUrl $urls, private readonly GeneralSettings $general, private readonly CacheVersions $versions, private readonly FailSoftCache $cache) {}

    public static function flush(): void
    {
        self::$pool = [];
    }

    /**
     * @return list<array{type: string, id: int, group: string, name: string, summary: string, slug: string, url: string, absoluteUrl: string}>
     */
    public function all(string $locale): array
    {
        if (isset(self::$pool[$locale])) {
            return self::$pool[$locale];
        }

        // Building the pool reads every public page of the language (hundreds of queries): it is shared through the cache and rebuilt only when
        // a page, an address or a language changes (their cache versions move).
        $key = 'related-links:pool:'.$locale.':'.implode('.', $this->versions->currentMany([CacheVersions::PAGE, CacheVersions::SLUGS, CacheVersions::LOCALES]));
        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            /** @var list<array{type: string, id: int, group: string, name: string, summary: string, slug: string, url: string, absoluteUrl: string}> $cached */
            return self::$pool[$locale] = $cached;
        }

        $built = $this->build($locale);
        $this->cache->put($key, $built, config()->integer('internal_links.pool_ttl_seconds'));

        return self::$pool[$locale] = $built;
    }

    /**
     * @return array{type: string, id: int, group: string, name: string, summary: string, slug: string, url: string, absoluteUrl: string}|null the live target, or null while it is not one
     */
    public function find(string $type, int $id, string $locale): ?array
    {
        foreach ($this->all($locale) as $candidate) {
            if ($candidate['type'] === $type && $candidate['id'] === $id) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * A short fingerprint of the pool, so suggestions are recomputed when a target appears, goes or is renamed.
     */
    public function fingerprint(string $locale): string
    {
        return hash('xxh3', implode('|', array_map(static fn (array $candidate): string => $candidate['type'].$candidate['id'].$candidate['name'].$candidate['slug'], $this->all($locale))));
    }

    /**
     * @return list<array{type: string, id: int, group: string, name: string, summary: string, slug: string, url: string, absoluteUrl: string}>
     */
    private function build(string $locale): array
    {
        $pool = [];

        foreach ($this->models() as $type => $models) {
            $slugs = Slug::query()->whereNotNull(self::COLUMNS[$type])->where('locale', $locale)->where('is_reserved', false)->pluck('slug', self::COLUMNS[$type]);

            foreach ($models as $model) {
                $slug = $slugs->get($model->getKey());
                $translation = $model->translation($locale);

                if (! is_string($slug) || $translation === null || ! $this->alternates->ready($model, $locale)) {
                    continue;
                }

                $name = (string) ($type === 'page' || $type === 'post' ? $translation->getAttribute('title') : $translation->getAttribute('name'));

                if ($name === '') {
                    continue;
                }

                $path = $model instanceof Page ? $this->urls->pagePath($model, $slug, $locale) : $this->urls->path($slug, $locale);
                $summary = (string) match ($type) {
                    'page' => $translation->getAttribute('summary'),
                    'post' => $translation->getAttribute('excerpt'),
                    'product' => $translation->getAttribute('short_description'),
                    default => $translation->getAttribute('description'),
                };

                $pool[] = [
                    'type' => $type,
                    'id' => (int) $model->getKey(),
                    'group' => $model instanceof Page ? 'page:'.$model->kind : $type,
                    'name' => $name,
                    'summary' => strip_tags($summary),
                    'slug' => $slug,
                    'url' => $path,
                    'absoluteUrl' => rtrim($this->general->site_url, '/').$path,
                ];
            }
        }

        return $pool;
    }

    /**
     * @return array<string, iterable<int, Product|Category|Page|Post>>
     */
    private function models(): array
    {
        return [
            'product' => Product::query()->with('translations')->where('status', PublicationStatus::Published)->orderBy('id')->get(),
            'category' => Category::query()->with('translations')->where('status', PublicationStatus::Published)->orderBy('id')->get(),
            'page' => Page::query()->with('translations')->where('status', PublicationStatus::Published)->whereNotIn('kind', config()->array('internal_links.excluded_page_kinds'))->whereNull('legal_document_id')->orderBy('id')->get(),
            'post' => Post::query()->with('translations')->where('status', PublicationStatus::Published)->orderBy('id')->get(),
        ];
    }
}
