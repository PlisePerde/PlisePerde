<?php

declare(strict_types=1);

namespace App\Services\Cache\PageCache;

use App\Services\Catalog\Listing\ListingParams;

/**
 * Which query values a cached page may carry (ONB-05, caching-performance.md section 4.2): the page number and the sort order, under
 * the parameter names of the page's language, and only with values the shop itself produces, so a crafted address cannot fill the cache
 * with endless variants. Tracking parameters never reach the key.
 */
final readonly class PageCacheQuery
{
    private const string PAGE_PATTERN = '/^[1-9][0-9]{0,2}$/';

    public function __construct(private ListingParams $params) {}

    /**
     * @param  array<array-key, mixed>  $query
     * @return array<string, string>|null the key part of the query, sorted by name; null when the request must bypass the cache
     */
    public function keyPart(array $query, string $locale): ?array
    {
        $pageName = $this->params->name('page', $locale);
        $sortName = $this->params->name('sort', $locale);
        $ignored = array_map(strval(...), config()->array('page_cache.ignored_query'));
        $part = [];

        foreach ($query as $name => $value) {
            $name = (string) $name;

            if (in_array($name, $ignored, true)) {
                continue;
            }

            if (! is_string($value) || ! $this->isKnownValue($name, $value, $pageName, $sortName, $locale)) {
                return null;
            }

            $part[$name] = $value;
        }

        ksort($part);

        return $part;
    }

    private function isKnownValue(string $name, string $value, string $pageName, string $sortName, string $locale): bool
    {
        if ($name === $pageName) {
            return preg_match(self::PAGE_PATTERN, $value) === 1;
        }

        if ($name !== $sortName) {
            return false;
        }

        foreach (config()->array('listing.sorts') as $sort) {
            if (is_string($sort) && $this->params->sortValue($sort, $locale) === $value) {
                return true;
            }
        }

        return false;
    }
}
