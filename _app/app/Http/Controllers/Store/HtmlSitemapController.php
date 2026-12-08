<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\RouteAlternates;
use App\Services\Store\HtmlSitemap;
use Illuminate\Contracts\View\View;

/**
 * The HTML site map page: every public page of the shop in one list, for visitors and crawlers (SEO-02).
 */
final readonly class HtmlSitemapController
{
    public function __invoke(HtmlSitemap $sitemap, JsonLdBuilder $jsonLd, RouteAlternates $routes): View
    {
        $locale = app()->getLocale();
        $title = (string) __('layout.sitemap.title');
        $url = $routes->canonical('site-map', $locale);
        $trail = $jsonLd->trail($locale, $title, $url);

        return view('store.sitemap', [
            'title' => $title,
            'canonical' => $url,
            'alternates' => $routes->all('site-map'),
            'sections' => $sitemap->sections($locale),
            'jsonLd' => $jsonLd->page($title, (string) __('layout.sitemap.intro'), $url, $locale, $trail),
            'breadcrumbs' => $jsonLd->crumbs($trail),
        ]);
    }
}
