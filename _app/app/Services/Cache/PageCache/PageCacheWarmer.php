<?php

declare(strict_types=1);

namespace App\Services\Cache\PageCache;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Fills the full-page cache by asking for every page of the per-language sitemap trees once, as a guest does (caching-performance.md
 * section 4). Run after a release or a content change, the first visitor of a page, in any language, meets a ready copy instead of
 * a cold render.
 */
final readonly class PageCacheWarmer
{
    /** The sitemap type that lists pictures, not pages. */
    private const string IMAGE_SITEMAP = 'sitemap-images';

    /**
     * @param  list<string>  $localePrefixes  address prefixes of the languages that live under their code ('en', 'de'…)
     */
    public function __construct(private array $localePrefixes, private int $timeoutSeconds) {}

    /**
     * @return list<string> every page address the sitemaps of all languages list
     */
    public function pageUrls(string $base): array
    {
        $urls = [];

        foreach (['', ...array_map(static fn (string $prefix): string => '/'.$prefix, $this->localePrefixes)] as $prefix) {
            foreach ($this->locs($base.$prefix.'/sitemap.xml') as $sitemap) {
                if (str_contains($sitemap, self::IMAGE_SITEMAP)) {
                    continue;
                }

                array_push($urls, ...$this->locs($this->onBase($sitemap, $base)));
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * @param  list<string>  $urls
     * @return array{warmed: int, failed: list<string>}
     */
    public function warm(array $urls, string $base, int $concurrency): array
    {
        $warmed = 0;
        $failed = [];

        foreach (array_chunk($urls, max(1, $concurrency)) as $chunk) {
            $responses = Http::pool(fn (Pool $pool): array => array_map(
                fn (string $url) => $pool->timeout($this->timeoutSeconds)->withoutRedirecting()->get($this->onBase($url, $base)),
                $chunk,
            ));

            foreach ($chunk as $index => $url) {
                $response = $responses[$index] ?? null;

                if ($response instanceof Response && $response->successful()) {
                    $warmed++;
                } else {
                    $failed[] = $url;
                }
            }
        }

        return ['warmed' => $warmed, 'failed' => $failed];
    }

    /**
     * @return list<string>
     */
    private function locs(string $address): array
    {
        try {
            $response = Http::timeout($this->timeoutSeconds)->get($address);
        } catch (ConnectionException) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        preg_match_all('#<loc>([^<]+)</loc>#', $response->body(), $matches);

        return array_map(static fn (string $loc): string => html_entity_decode(trim($loc), ENT_QUOTES | ENT_XML1), $matches[1]);
    }

    /**
     * The same path on the asked base: a sitemap names its public host, a run on the server reaches the shop through its own address.
     */
    private function onBase(string $url, string $base): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return $base.(is_string($path) ? $path : '/').(is_string($query) ? '?'.$query : '');
    }
}
