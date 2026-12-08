<?php

declare(strict_types=1);

namespace App\Services\Cache\PageCache;

use App\Services\Cache\CacheVersions;
use App\Services\Cache\DeployStamp;
use Illuminate\Http\Request;

/**
 * page:{versions}:{deploy}:{locale}:{zone}:{hash of host}:{hash of path and key query} (ONB-05, caching-performance.md section 4.2).
 */
final readonly class PageCacheKey
{
    public function __construct(private CacheVersions $versions, private PageCacheRegion $region, private PageCacheQuery $query) {}

    public function for(Request $request): string
    {
        $versions = array_map(fn (mixed $group): int => $this->versions->current((string) $group), config()->array('page_cache.version_groups'));
        $query = $this->query->keyPart($request->query(), app()->getLocale()) ?? [];

        return implode(':', [
            'page',
            implode('.', $versions),
            DeployStamp::current(),
            app()->getLocale(),
            $this->region->part(),
            sha1($request->getHttpHost()),
            sha1($request->getPathInfo().'?'.http_build_query($query)),
        ]);
    }
}
