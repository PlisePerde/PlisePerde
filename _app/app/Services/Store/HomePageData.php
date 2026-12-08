<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Content\DefaultHomeLayout;
use App\Services\Reviews\StoreReviewService;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Seo\HomeAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\RouteSeoDefaults;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;

/**
 * What the home view draws, for the published page and for the panel preview of its draft.
 */
final readonly class HomePageData
{
    public function __construct(
        private GeneralSettings $general,
        private StoreMenu $menu,
        private NewArrivals $arrivals,
        private StoreReviewService $storeReviews,
        private StorePages $pages,
        private HomeAlternates $alternates,
        private ContentUrl $urls,
        private JsonLdBuilder $jsonLd,
        private HomeCampaign $campaign,
        private SeoMetaResolver $seo,
        private MarkdownMirror $mirror,
        private RouteSeoDefaults $defaults,
        private HomeSlides $slides,
        private HomeTicker $ticker,
        private CategoryDescriptions $descriptions,
    ) {}

    /**
     * @param  list<array<string, mixed>>|null  $blocks  the resolved blocks of the language, null for the default layout
     * @return array<string, mixed>
     */
    public function for(string $locale, ?array $blocks): array
    {
        $categories = $this->descriptions->attach($this->menu->categories(), $locale);
        $seoDefault = $this->defaults->for(SeoTarget::ROUTE_HOME, $locale);
        $slogan = $this->general->brand_slogan[$locale] ?? null;
        $cartUrl = $this->pages->url('cart');

        return [
            'brand' => $this->general->brand_name,
            'canonical' => $this->alternates->canonical(),
            'alternates' => $this->alternates->all(),
            'seo' => $this->seo->resolve(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale, $seoDefault['page_type'], $seoDefault['title'], $seoDefault['description']),
            'markdownUrl' => $this->mirror->has(MarkdownMirror::HOME_SLUG, $locale) ? $this->mirror->url(MarkdownMirror::HOME_SLUG, $locale) : null,
            'jsonLd' => $this->jsonLd->home($this->alternates->canonical(), $this->pages->url('search'), $locale),
            'homeUrl' => $this->urls->path('', $locale),
            'slogan' => $slogan,
            'blocks' => $blocks,
            // The default layout opens with the slider; a built layout carries its own among the blocks.
            'slider' => $blocks === null ? $this->slides->defaults($locale, $slogan ?? $this->general->brand_name, $categories[0]['url'] ?? null, $cartUrl, $this->campaign->for($locale)) : null,
            'categories' => $categories,
            'ticker' => $blocks === null ? $this->ticker->items(DefaultHomeLayout::ticker($locale)['items'], $locale) : [],
            'newArrivals' => $this->arrivals->latest($locale, NewArrivals::HOME_COUNT),
            'storeSummary' => $this->storeReviews->summary(),
            'storeReviews' => $this->storeReviews->latest(firstLocale: $locale),
        ];
    }
}
