<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Page;
use App\Services\Localization\Locales;
use App\Settings\GeneralSettings;

/**
 * The only place that builds content URLs, so address bar, canonical, og:url, sitemap, breadcrumb and
 * JSON-LD are identical (YON-10, YON-11). The default language has no prefix; every URL ends with "/".
 */
final readonly class ContentUrl
{
    public function __construct(private Locales $locales, private GeneralSettings $general) {}

    public function path(string $slug, ?string $locale = null): string
    {
        $locale ??= $this->locales->default()->code;
        $slug = trim($slug, '/');
        $segments = [];

        if ($locale !== $this->locales->default()->code) {
            $segments[] = $locale;
        }

        if ($slug !== '') {
            $segments[] = $slug;
        }

        return '/'.implode('/', $segments).($segments === [] ? '' : '/');
    }

    /**
     * The home page in a language (the current one by default): "/" for the default language, "/en/" for the others.
     */
    public function home(?string $locale = null): string
    {
        return $this->path('', $locale ?? app()->getLocale());
    }

    public function absolute(string $slug, ?string $locale = null): string
    {
        return rtrim($this->general->site_url, '/').$this->path($slug, $locale);
    }

    /**
     * The address of a brand page: the language's brand segment and the slug (`/marka/fenetre/`, `/en/brand/fenetre/`). A brand
     * is the one content type that lives one level below the root; the hub and every other page keep `path`.
     */
    public function brandPath(string $slug, ?string $locale = null): string
    {
        $locale ??= $this->locales->default()->code;
        $segment = config()->array('urls.brand_segments')[$locale] ?? config()->array('urls.brand_segments')[$this->locales->default()->code];

        return $this->path((string) $segment.'/'.trim($slug, '/'), $locale);
    }

    public function brandAbsolute(string $slug, ?string $locale = null): string
    {
        return rtrim($this->general->site_url, '/').$this->brandPath($slug, $locale);
    }

    /**
     * The address of a blog category page: the language's category segment and the slug (`/kategori/genel/`, `/en/category/general/`).
     */
    public function blogCategoryPath(string $slug, ?string $locale = null): string
    {
        $locale ??= $this->locales->default()->code;
        $segment = config()->array('urls.blog_category_segments')[$locale] ?? config()->array('urls.blog_category_segments')[$this->locales->default()->code];

        return $this->path((string) $segment.'/'.trim($slug, '/'), $locale);
    }

    public function blogCategoryAbsolute(string $slug, ?string $locale = null): string
    {
        return rtrim($this->general->site_url, '/').$this->blogCategoryPath($slug, $locale);
    }

    /**
     * The address of a page of any kind: a brand page and a blog category page under their segments, every other page at the root.
     */
    public function pagePath(Page $page, string $slug, ?string $locale = null): string
    {
        return match ($page->kind) {
            Page::KIND_BRAND => $this->brandPath($slug, $locale),
            Page::KIND_BLOG_CATEGORY => $this->blogCategoryPath($slug, $locale),
            default => $this->path($slug, $locale),
        };
    }

    public function pageAbsolute(Page $page, string $slug, ?string $locale = null): string
    {
        return rtrim($this->general->site_url, '/').$this->pagePath($page, $slug, $locale);
    }
}
