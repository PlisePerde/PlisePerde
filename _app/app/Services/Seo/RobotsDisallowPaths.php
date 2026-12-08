<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\StorePages;

/**
 * Every private path crawlers skip, in every active language: the pages tagged `private` in the page map are read from the
 * page map (so a new language or a renamed slug needs no edit here), followed by the customer panel's fixed paths (`CustomerPanelPaths`).
 */
final readonly class RobotsDisallowPaths
{
    public function __construct(private Locales $locales, private StorePages $pages, private CustomerPanelPaths $panel) {}

    /**
     * Deterministic: sorted, so the same set always gives the same file and ETag (sitemap-robots.md §2 step 4).
     *
     * @return list<string>
     */
    public function all(): array
    {
        $paths = [];

        foreach ($this->pages->privateKeys() as $key) {
            foreach ($this->locales->active() as $locale) {
                $paths[] = $this->pages->path($key, $locale->code);
            }
        }

        // The offline fallback page of the service worker, in every language (page-map §7, `N-n`).
        foreach ($this->locales->active() as $locale) {
            $paths[] = ($locale->is_default ? '' : '/'.$locale->code).'/offline/';
        }

        $paths = array_values(array_unique([...$paths, ...$this->panel->disallowed(), ...array_values(array_filter(config()->array('seo.robots_disallow_prefixes'), is_string(...)))]));
        sort($paths, SORT_STRING);

        return $paths;
    }
}
