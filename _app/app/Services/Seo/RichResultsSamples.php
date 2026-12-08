<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\Locales;
use App\Settings\SeoSettings;

/**
 * The addresses to hand-check in Google's Rich Results Test and the schema.org validator before go-live (T-2.15.09, TK-1373): the
 * first address of every sitemap type in the default language, the schema types it must carry and the checker links for it.
 */
final readonly class RichResultsSamples
{
    public function __construct(private SitemapBuilder $sitemap, private Locales $locales, private SeoSettings $seo) {}

    /**
     * @return list<array{type: string, url: string, expected: list<string>, test_link: string, validator_link: string}>
     */
    public function rows(): array
    {
        $locale = $this->locale();
        $rows = [];

        foreach (SitemapBuilder::TYPES as $type) {
            if (! $this->sitemap->isKnown($locale, $type)) {
                continue;
            }

            preg_match('~<url><loc>([^<]+)</loc>~', $this->sitemap->urlset($locale, $type)['body'], $match);
            $url = html_entity_decode($match[1] ?? '', ENT_XML1);

            if ($url === '') {
                continue;
            }

            $rows[] = [
                'type' => $type,
                'url' => $url,
                'expected' => array_values(array_map(strval(...), config()->array('seo.rich_results.expected.'.$type, []))),
                'test_link' => config()->string('seo.rich_results.test_url').rawurlencode($url),
                'validator_link' => config()->string('seo.rich_results.validator_url').rawurlencode($url),
            ];
        }

        return $rows;
    }

    private function locale(): string
    {
        $default = $this->locales->default()->code;

        return in_array($default, $this->seo->indexable_locales, true) ? $default : (string) ($this->seo->indexable_locales[0] ?? $default);
    }
}
