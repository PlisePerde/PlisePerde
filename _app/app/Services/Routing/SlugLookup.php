<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Slug;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;

/**
 * The cached read of the slug registry (ADR-0004, "çözücü önbelleği zorunlu"). Only addresses that exist are cached, so made-up
 * paths cannot fill the store; every write to a slug bumps the version (SlugObserver) and orphans the older entries.
 */
final readonly class SlugLookup
{
    private const int TTL_SECONDS = 3600;

    public function __construct(private CacheVersions $versions, private FailSoftCache $cache) {}

    public function find(string $locale, string $slug): ?Slug
    {
        $key = 'slug:v'.$this->versions->current(CacheVersions::SLUGS).':'.$locale.':'.sha1($slug);
        $row = $this->cache->get($key);

        if (! is_array($row)) {
            $found = Slug::query()->where('locale', $locale)->where('slug', $slug)->first();

            if (! $found instanceof Slug) {
                return null;
            }

            $row = $found->getAttributes();
            $this->cache->put($key, $row, self::TTL_SECONDS);
        }

        return (new Slug)->newFromBuilder($row);
    }
}
