<?php

declare(strict_types=1);

namespace App\Services\Cache;

use App\Services\Catalog\Listing\ListingCatalog;

/**
 * One value that changes whenever something a public technical document (sitemap, llms.txt, mirror, robots.txt) is built from
 * changed: pages and settings, catalogue, prices, stock, exchange rates and languages all bump one of these versions.
 */
final readonly class PublicContentStamp
{
    private const array GROUPS = [
        CacheVersions::PAGE, CacheVersions::SITEMAP, CacheVersions::LOCALES, CacheVersions::MD, CacheVersions::LLMS, CacheVersions::ROBOTS,
        ListingCatalog::CACHE_GROUP, 'jsonld', 'price', 'feed',
    ];

    public function __construct(private CacheVersions $versions) {}

    public function value(): string
    {
        return implode('.', $this->versions->currentMany(self::GROUPS));
    }
}
