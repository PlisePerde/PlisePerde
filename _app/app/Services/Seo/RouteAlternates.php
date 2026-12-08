<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;

/**
 * Canonical and hreflang set of the fixed storefront pages that are indexable (page-map "İ": blog index, measurement
 * appointment, dealer application, showroom, Instagram): one entry per indexable active language, plus
 * x-default when that language is listed (SEO-24…SEO-28). The head and the sitemap read the same answer.
 */
final readonly class RouteAlternates
{
    private const string BLOG_PAGE = 'blog';

    public function __construct(private Locales $locales, private StorePages $pages, private GeneralSettings $general, private SeoSettings $seo, private SeoMetaResolver $resolver) {}

    public function canonical(string $page, ?string $locale = null): string
    {
        return rtrim($this->general->site_url, '/').$this->pages->path($page, $locale ?? app()->getLocale());
    }

    /**
     * Whether the fixed page may be indexed in the language: the language is indexable and, for the blog index, its SEO row
     * does not say `noindex`.
     */
    public function indexable(string $page, string $locale): bool
    {
        return $page === self::BLOG_PAGE
            ? $this->resolver->allowsIndexing(SeoTarget::route(SeoTarget::ROUTE_BLOG_INDEX), $locale)
            : $this->resolver->isIndexableLocale($locale);
    }

    /**
     * @return array<string, string> hreflang => absolute URL
     */
    public function all(string $page): array
    {
        $alternates = [];
        $byCode = [];

        foreach ($this->locales->active() as $locale) {
            if ($this->indexable($page, $locale->code)) {
                $byCode[$locale->code] = $alternates[$locale->language_tag] = $this->canonical($page, $locale->code);
            }
        }

        if (isset($byCode[$this->seo->x_default_locale])) {
            $alternates['x-default'] = $byCode[$this->seo->x_default_locale];
        }

        return $alternates;
    }
}
