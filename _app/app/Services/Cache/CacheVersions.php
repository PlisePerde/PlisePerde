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
        return (int) app(FailSoftCache::class)->get(self::KEY_PREFIX.$group, 1);
    }

    /**
     * The current versions of several groups in one cache round trip instead of one read per group.
     *
     * @param  list<string>  $groups
     * @return list<int>
     */
    public function currentMany(array $groups): array
    {
        $stored = app(FailSoftCache::class)->many(array_map(static fn (string $group): string => self::KEY_PREFIX.$group, $groups));

        return array_map(static fn (string $group): int => (int) ($stored[self::KEY_PREFIX.$group] ?? 1), $groups);
    }

    public function bump(string $group): int
    {
        $key = self::KEY_PREFIX.$group;

        // Read-add-write would lose one of two bumps that arrive together; the store's own increment is atomic.
        Cache::add($key, 1);
        $next = Cache::increment($key);

        if (! is_int($next)) {
            $next = $this->current($group) + 1;
            Cache::forever($key, $next);
        }

        return $next;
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
