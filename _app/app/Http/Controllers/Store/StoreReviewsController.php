<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\Page;
use App\Services\Content\InfoPages;
use App\Services\Content\LiveFacts;
use App\Services\Reviews\ReviewLedger;
use App\Services\Routing\StorePages;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\RouteAlternates;
use App\Services\Seo\SeoMetaResolver;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;

/**
 * The customer reviews page (spec 109): the words of the page are the Customer Reviews information page edited in the admin panel;
 * under its header the scale says where the reviews come from and states the publication rules, the ledger lists every product
 * and store review newest first, and the guide and the questions follow. The questions are only the SEO panel's list (ADR-0802).
 * No review feeds the page's structured data: a shop's own reviews of itself earn no review snippet (YRM-33, spec 109 §2), so the
 * page says only what it is. Without the information page (not seeded yet) the page keeps the language-file title and intro.
 */
final readonly class StoreReviewsController
{
    public function __invoke(InfoPages $info, JsonLdBuilder $jsonLd, RouteAlternates $routes, StorePages $pages, MarkdownMirror $mirror, SeoMetaResolver $seo, LiveFacts $facts, ReviewLedger $ledger): View
    {
        $locale = app()->getLocale();
        $content = $info->reviewsContent($locale);
        $title = $facts->fill($content['title'] ?? (string) __('product_reviews.page.title'), $locale);
        $summary = $facts->fill($content['summary'] ?? (string) __('product_reviews.page.intro'), $locale);
        $url = $routes->canonical('store.reviews', $locale);
        $trail = $jsonLd->trail($locale, $title, $url);
        $meta = ($content['page'] ?? null) instanceof Page ? $seo->resolve(SeoTarget::of($content['page']), $locale, 'store-reviews', $title, $summary) : null;
        $faq = array_map(static fn (array $item): array => ['question' => $facts->fill($item['question'], $locale), 'answer' => $facts->fill($item['answer'], $locale)] + $item, $meta->faq ?? []);
        // The page is a content page, so its mirror answers under the page's own slug (the fixed-page list exempts it, config/seo.php).
        $slug = basename(trim((string) parse_url($pages->url('store.reviews'), PHP_URL_PATH), '/'));

        return view('store.store-reviews', [
            'title' => $title,
            // The information page's own search title and description, edited in the admin panel (not the language-file fallback).
            'seo' => $meta,
            'summary' => $summary,
            'blocks' => $facts->fillAll($content['blocks'] ?? [], $locale),
            'faq' => $faq,
            'scale' => $ledger->scale($locale),
            'canonical' => $url,
            'alternates' => $routes->all('store.reviews'),
            'breadcrumbs' => $jsonLd->crumbs($trail),
            'jsonLd' => $jsonLd->page($title, $summary, $url, $locale, $trail, $faq),
            'storePage' => $pages->url('store.reviews'),
            'markdownUrl' => $mirror->has($slug, $locale) ? $mirror->url($slug, $locale) : null,
        ]);
    }
}
