<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Version keys replace tag flushes because the database cache driver has no tag support (ONB-08).
 * A cache key embeds the current version of its group; bumping the version orphans the old entries.
 */
final class CacheVersions
{
    public const string PAGE = 'page';

    public const string LOCALES = 'locales';

    public const string SITEMAP = 'sitemap';

    public const string MENU = 'menu';

    public const string SLUGS = 'slugs';

    public const string REDIRECTS = 'redirects';

    public const string MD = 'md';

    public const string LLMS = 'llms';

    public const string ROBOTS = 'robots';

    public const string PRICE = 'price';

    public const string SEARCH_POPULAR = 'search-popular';

    private const string KEY_PREFIX = 'cache-version:';

    public function current(string $group): int
    {
        // Read many times while one page is built (every cache key embeds a version); bump() empties the memo.
        return app(RequestMemo::class)->remember(
            self::KEY_PREFIX.$group,
            static fn (): int => (int) app(FailSoftCache::class)->get(self::KEY_PREFIX.$group, 1),
        );
    }

    /**
     * The current versions of several groups in one cache round trip instead of one read per group.
     *
     * @param  list<string>  $groups
     * @return list<int>
     */
    public function currentMany(array $groups): array
    {
        $memo = app(RequestMemo::class);
        $missing = array_values(array_filter($groups, fn (string $group): bool => ! $memo->has(self::KEY_PREFIX.$group)));

        if ($missing !== []) {
            $stored = app(FailSoftCache::class)->many(array_map(static fn (string $group): string => self::KEY_PREFIX.$group, $missing));

            foreach ($missing as $group) {
                $memo->remember(self::KEY_PREFIX.$group, static fn (): int => (int) ($stored[self::KEY_PREFIX.$group] ?? 1));
            }
        }

        return array_map($this->current(...), $groups);
    }

    public function bump(string $group): int
    {
        $key = self::KEY_PREFIX.$group;

        // Read-add-write would lose one of two bumps that arrive together; the store's own increment is atomic.
        Cache::add($key, 1);
        $next = Cache::increment($key);

        // A store without SQL (array, Redis) sends no write the memo could notice.
        app(RequestMemo::class)->forget(self::KEY_PREFIX.$group);

        if (! is_int($next)) {
            $next = $this->current($group) + 1;
            Cache::forever($key, $next);
        }

        return $next;
    }

    /**
     * Written text of a guest page that bypasses Eloquent events (query-builder writes): guest pages, mirrors, sitemaps and llms files.
     */
    public function bumpContentAfterCommit(): void
    {
        $this->bumpAfterCommit(self::PAGE, self::MD, self::SITEMAP, self::LLMS);
    }

    /**
     * For writes that run inside a transaction: bumping before the commit would let a parallel request rebuild the page from the old
     * rows under the new version. Without an open transaction the bump happens at once.
     */
    public function bumpAfterCommit(string ...$groups): void
    {
        DB::afterCommit(function () use ($groups): void {
            foreach ($groups as $group) {
                $this->bump($group);
            }
        });
    }
}
