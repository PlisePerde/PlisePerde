<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Route;

/**
 * The public pages without personal data that have a Markdown mirror although crawlers must not index them: the cart, the search,
 * the sign-in … (`seo.mirror.utility_pages`, AI-04). Each one is found by its address in a language; a language that is switched off,
 * or a panel page whose route does not exist, has none.
 */
final readonly class UtilityPages
{
    public function __construct(private StorePages $pages, private Locales $locales, private GeneralSettings $general) {}

    /** The id of the page an address names in the language, or null. */
    public function find(string $slug, string $locale): ?string
    {
        foreach (array_keys(config()->array('seo.mirror.utility_pages')) as $id) {
            if ($this->slug((string) $id, $locale) === $slug) {
                return (string) $id;
            }
        }

        return null;
    }

    public function exists(string $id, string $locale): bool
    {
        return $this->path($id, $locale) !== null;
    }

    public function noindex(string $id): bool
    {
        return (bool) config('seo.mirror.utility_pages.'.$id.'.noindex', true);
    }

    public function canonical(string $id, string $locale): string
    {
        return rtrim($this->general->site_url, '/').(string) $this->path($id, $locale);
    }

    public function slug(string $id, string $locale): ?string
    {
        $path = $this->path($id, $locale);

        return $path === null ? null : basename(rtrim($path, '/'));
    }

    private function path(string $id, string $locale): ?string
    {
        $definition = config('seo.mirror.utility_pages.'.$id);

        if (! is_array($definition) || ! in_array($locale, $this->locales->codes(), true)) {
            return null;
        }

        if (isset($definition['page'])) {
            return $this->pages->path((string) $definition['page'], $locale);
        }

        $name = 'filament.customer'.($locale === $this->locales->default()->code ? '' : '-'.$locale).'.'.$definition['panel'];

        return Route::has($name) ? route($name, [], false) : null;
    }
}
