<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Seo\HomeFacts;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Services\Content\DefaultHomeLayout;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Seo\HomeAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\RouteSeoDefaults;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Carbon;

/**
 * What the home view draws, for the published page and for the panel preview of its draft.
 */
final readonly class HomePageData
{
    public function __construct(
        private GeneralSettings $general,
        private StoreMenu $menu,
        private NewArrivals $arrivals,
        private HomeContent $content,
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
        $seo = $this->seo->resolve(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale, $seoDefault['page_type'], $seoDefault['title'], $seoDefault['description']);
        $facts = new HomeFacts($seo->description, $seo->ogImage?->url, $seo->ogImage?->alt, $this->modified($locale));

        return [
            'brand' => $this->general->brand_name,
            'canonical' => $this->alternates->canonical(),
            'alternates' => $this->alternates->all(),
            'seo' => $seo,
            'markdownUrl' => $this->mirror->has(MarkdownMirror::HOME_SLUG, $locale) ? $this->mirror->url(MarkdownMirror::HOME_SLUG, $locale) : null,
            'jsonLd' => $this->jsonLd->home($this->alternates->canonical(), $this->pages->url('search'), $locale, $this->models($blocks, $categories, $locale), $this->prices($blocks, $locale), $facts, $seo->faq),
            // The page's questions under the article (spec 097); the same pairs go into its FAQPage data.
            'faq' => $seo->faq,
            'homeUrl' => $this->urls->path('', $locale),
            'slogan' => $slogan,
            'blocks' => $blocks,
            // The default layout opens with the slider; a built layout carries its own among the blocks.
            'slider' => $blocks === null ? $this->slides->defaults($locale, $slogan ?? $this->general->brand_name, $categories[0]['url'] ?? null, $cartUrl, $this->campaign->for($locale)) : null,
            'categories' => $categories,
            'ticker' => $blocks === null ? $this->ticker->items(DefaultHomeLayout::ticker($locale)['items'], $locale) : [],
            'newArrivals' => $this->arrivals->latest($locale, NewArrivals::HOME_COUNT),
            'reviews' => $blocks === null ? $this->content->defaultReviews($locale) : null,
        ];
    }

    /**
     * When the page in this language last changed: its own row, which every save of the home page editor touches.
     */
    private function modified(string $locale): ?string
    {
        $updated = PageTranslation::query()->whereIn('page_id', Page::query()->select('id')->where('kind', Page::KIND_HOME))->where('locale', $locale)->value('updated_at');

        return $updated === null ? null : Carbon::parse((string) $updated, 'UTC')->toIso8601String();
    }

    /**
     * The model row as the page shows it: the built page's category block, or the default layout's cards under the default words.
     *
     * @param  list<array<string, mixed>>|null  $blocks
     * @param  list<array<string, mixed>>  $categories
     * @return array{name: string, description: string, items: list<array{name: string, url: string}>}|null
     */
    private function models(?array $blocks, array $categories, string $locale): ?array
    {
        $block = $blocks === null ? ['items' => $categories] : collect($blocks)->firstWhere('type', 'categories');

        if (! is_array($block) || ($block['items'] ?? []) === []) {
            return null;
        }

        return [
            'name' => (string) ($block['title'] ?? __('store.home.categories_title', ['brand' => $this->general->brand_name], $locale)),
            'description' => (string) ($block['intro'] ?? __('store.home.models_intro', [], $locale)),
            'items' => array_map(static fn (array $item): array => ['name' => (string) $item['name'], 'url' => (string) $item['url']], array_values($block['items'])),
        ];
    }

    /**
     * The price section as the page shows it: its heading, its sentence and every product of its tabs, tab by tab.
     *
     * @param  list<array<string, mixed>>|null  $blocks
     * @return array{name: string, description: string, items: list<array{name: string, url: string}>}|null
     */
    private function prices(?array $blocks, string $locale): ?array
    {
        $block = $blocks === null ? null : collect($blocks)->first(static fn (array $block): bool => ($block['type'] ?? null) === 'products' && isset($block['tabs']));

        if (! is_array($block)) {
            return null;
        }

        $items = [];

        foreach ($block['tabs'] as $tab) {
            foreach ($tab['cards'] as $card) {
                $items[] = ['name' => (string) $card['name'], 'url' => (string) $card['url']];
            }
        }

        return [
            'name' => (string) ($block['title'] ?? __('store.home.new_title', [], $locale)),
            'description' => (string) ($block['intro'] ?? __('store.home.new_description', [], $locale)),
            'items' => $items,
        ];
    }
}
