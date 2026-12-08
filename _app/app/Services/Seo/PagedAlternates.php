<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\Locales;
use App\Settings\SeoSettings;

/**
 * The hreflang set of page n of a list: only the languages whose list also has a page n, each pointing at its own page n with its
 * own page parameter name (SEO-28), so the self entry matches the canonical.
 */
final readonly class PagedAlternates
{
    public function __construct(private Locales $locales, private SeoSettings $seo) {}

    /**
     * @param  array<string, string>  $alternates  hreflang => address of the first page
     * @param  \Closure(string): ?string  $pageQuery  language code => query string of page n (`sayfa=2`), null when that language has no page n
     * @return array<string, string>
     */
    public function apply(array $alternates, \Closure $pageQuery): array
    {
        $paged = [];
        $default = null;

        foreach ($this->locales->active() as $locale) {
            if (! isset($alternates[$locale->language_tag])) {
                continue;
            }

            $query = $pageQuery($locale->code);

            if ($query === null) {
                continue;
            }

            $paged[$locale->language_tag] = $alternates[$locale->language_tag].'?'.$query;
            $default = $locale->code === $this->seo->x_default_locale ? $paged[$locale->language_tag] : $default;
        }

        if ($default !== null && isset($alternates['x-default'])) {
            $paged['x-default'] = $default;
        }

        return $paged;
    }
}
