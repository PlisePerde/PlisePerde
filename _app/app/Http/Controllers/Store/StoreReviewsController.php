<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Content\InfoPages;
use App\Services\Routing\StorePages;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\RouteAlternates;
use Illuminate\Contracts\View\View;

/**
 * The customer reviews page (spec 087): the words of the page are the Customer Reviews information page edited in the admin panel, the
 * list under them is the shop's own review list. Store reviews never feed any structured data (YRM-33), so the page says only what it is.
 * Without the information page (not seeded yet) the page keeps the language-file title and intro it had.
 */
final readonly class StoreReviewsController
{
    public function __invoke(InfoPages $info, JsonLdBuilder $jsonLd, RouteAlternates $routes, StorePages $pages): View
    {
        $locale = app()->getLocale();
        $content = $info->reviewsContent($locale);
        $title = $content['title'] ?? (string) __('product_reviews.page.title');
        $summary = $content['summary'] ?? (string) __('product_reviews.page.intro');
        $url = $routes->canonical('store.reviews', $locale);
        $trail = $jsonLd->trail($locale, $title, $url);

        return view('store.store-reviews', [
            'title' => $title,
            'summary' => $summary,
            'blocks' => $content['blocks'] ?? [],
            'faq' => $content['faq'] ?? [],
            'canonical' => $url,
            'alternates' => $routes->all('store.reviews'),
            'breadcrumbs' => $jsonLd->crumbs($trail),
            'jsonLd' => $jsonLd->page($title, $summary, $url, $locale, $trail, $content['faq'] ?? []),
            'storePage' => $pages->url('store.reviews'),
        ]);
    }
}
