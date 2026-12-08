<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Support\Facades\Route;

/**
 * Names and addresses of the localized storefront pages declared in config/store_pages.php.
 * Routes of the default language are named "{key}", every other language "{key}.{locale}".
 */
final readonly class StorePages
{
    public function name(string $key, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === $this->defaultLocale() ? $key : $key.'.'.$locale;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function url(string $key, array $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        $name = $this->name($key, $locale);

        if (! Route::has($name)) {
            $name = $this->name($key, $this->defaultLocale());
        }

        return route($name, $parameters, $absolute);
    }

    /**
     * Path of a page that carries one public id after its slug, e.g. "/en/order/{id}/".
     */
    public function pathWithId(string $key, string $publicId, string $locale): string
    {
        $slug = $this->slug($key, $locale);

        return ($locale === $this->defaultLocale() ? '/' : '/'.$locale.'/').$slug.'/'.$publicId.'/';
    }

    /**
     * Path of a page without parameters, relative to the site root.
     */
    public function path(string $key, string $locale): string
    {
        $slug = $this->slug($key, $locale);

        return ($locale === $this->defaultLocale() ? '/' : '/'.$locale.'/').$slug.'/';
    }

    /**
     * Keys of the pages tagged `private` in the page map: the ones crawlers must skip.
     *
     * @return list<string>
     */
    public function privateKeys(): array
    {
        /** @var array<string, array{private?: bool}> $pages */
        $pages = config('store_pages.pages');

        return array_keys(array_filter($pages, static fn (array $page): bool => ($page['private'] ?? false) === true));
    }

    /**
     * The language whose pages have no prefix and whose routes carry the bare key; the same value routes/web.php registers them with.
     */
    private function defaultLocale(): string
    {
        return config()->string('store_pages.default_locale');
    }

    /**
     * Keys contain dots ("order.thanks"), so the page table is read as an array, not through dot notation.
     */
    private function slug(string $key, string $locale): string
    {
        /** @var array<string, array{slugs: array<string, string>}> $pages */
        $pages = config('store_pages.pages');

        return $pages[$key]['slugs'][$locale] ?? $pages[$key]['slugs'][$this->defaultLocale()];
    }
}
