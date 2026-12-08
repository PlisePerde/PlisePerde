<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Seo\SitemapBuilder;

/**
 * The content of the HTML site map page. It reads the very addresses of the XML sitemap of the language (SitemapBuilder::groups), so the
 * two always list the same set (ADR-0780): published, translated and indexable content only, grouped by sitemap type and never cut.
 *
 * @phpstan-type Link array{label: string, url: string}
 */
final readonly class HtmlSitemap
{
    public function __construct(private SitemapBuilder $sitemaps) {}

    /**
     * @return array<string, list<Link>> sitemap type => links
     */
    public function sections(string $locale): array
    {
        return array_map(static fn (array $entries): array => array_map(static fn (array $entry): array => ['label' => $entry['label'], 'url' => (string) parse_url($entry['loc'], PHP_URL_PATH)], $entries), $this->sitemaps->groups($locale));
    }
}
