<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Localization\Locales;
use App\Services\Routing\SiteUrl;
use App\Services\Store\Language\LanguageTargets;

/**
 * The language choice of the shell (translation.md section 7): every switched-on language with the address of this same page in
 * it. A language the page does not exist in has no address; the shell then says so instead of sending the visitor elsewhere.
 * It holds nothing about the visitor, so it is safe in the full-page cache.
 */
final readonly class LanguageSwitcher
{
    public function __construct(private Locales $locales, private LanguageTargets $targets) {}

    /**
     * @param  array<string, string>  $alternates  hreflang => address, for a view whose address names no shop page (a draft preview)
     * @return list<array{code: string, tag: string, name: string, url: string|null, current: bool}> empty when only one language is on
     */
    public function links(array $alternates = []): array
    {
        $active = $this->locales->active();

        if ($active->count() < 2) {
            return [];
        }

        $targets = $this->targets->for(request());
        $links = [];

        foreach ($active as $locale) {
            $alternate = $alternates[$locale->language_tag] ?? null;
            $links[] = [
                'code' => $locale->code,
                'tag' => $locale->language_tag,
                'name' => $locale->name,
                // Relative: a copy of the shop served from another host is never left by switching language (TD-003).
                'url' => $targets[$locale->code] ?? ($alternate === null ? null : SiteUrl::relative($alternate)),
                'current' => $locale->code === app()->getLocale(),
            ];
        }

        return $links;
    }
}
