<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Settings\SeoSettings;

/**
 * Canonical and hreflang set of the home page: one entry per indexable active language, plus x-default when its language is one of them (SEO-24…SEO-28).
 */
final readonly class HomeAlternates
{
    public function __construct(private Locales $locales, private ContentUrl $urls, private SeoSettings $seo) {}

    public function canonical(?string $locale = null): string
    {
        return $this->urls->absolute('', $locale ?? app()->getLocale());
    }

    /**
     * @return array<string, string> hreflang => absolute URL
     */
    public function all(): array
    {
        $alternates = [];

        foreach ($this->locales->active() as $locale) {
            if (! in_array($locale->code, $this->seo->indexable_locales, true)) {
                continue;
            }

            $alternates[$locale->language_tag] = $this->urls->absolute('', $locale->code);
        }

        $default = $this->seo->x_default_locale;

        if ($this->locales->isActive($default) && in_array($default, $this->seo->indexable_locales, true)) {
            $alternates['x-default'] = $this->urls->absolute('', $default);
        }

        return $alternates;
    }
}
