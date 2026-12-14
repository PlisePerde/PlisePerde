<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Services\Routing\StorePages;
use App\Services\Store\NewArrivals;
use App\Services\Store\StoreMenu;

/**
 * What the shop shows on its home page in a language nobody has built yet, as editor blocks (spec 068): the editor opens
 * with it, so every part the visitor sees can be changed. Nothing is stored until the editor saves.
 */
final readonly class HomeStartingBlocks
{
    public function __construct(private StoreMenu $menu, private StorePages $pages, private FabricFinderDefaults $finder) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function for(string $locale): array
    {
        $categoryUrl = $this->menu->firstCategoryUrl($locale);
        // The ready headline is the slogan or the brand; the block keeps the placeholder, never the words (ICR-10).
        $slider = DefaultHomeLayout::slider($locale, $categoryUrl, HomeSliderBlock::BRAND_PLACEHOLDER);
        // The default slider offers the cart beside the first button.
        $slider['slides'][0] += ['secondary_label' => (string) trans('store.home.cta_cart', [], $locale), 'secondary_url' => (string) parse_url($this->pages->url('cart', [], $locale), PHP_URL_PATH)];

        return array_values(array_filter([
            $slider,
            DefaultHomeLayout::ticker($locale),
            // Shows only while a campaign runs.
            ['type' => 'campaign'],
            ['type' => 'categories'],
            ['type' => 'products', 'source' => HomeBlocks::SOURCE_NEWEST, 'count' => NewArrivals::HOME_COUNT],
            $this->finder->block($locale),
            DefaultHomeLayout::steps($locale),
            DefaultHomeLayout::features($locale),
            ['type' => 'store_reviews', 'count' => HomeSectionBlocks::DEFAULT_REVIEWS],
            $categoryUrl === null ? null : DefaultHomeLayout::callToAction($locale, $categoryUrl),
        ]));
    }
}
