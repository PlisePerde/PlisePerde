<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The sections of the home page that exist before an editor builds it, in one place: the default layout draws them and the
 * editor can start from them. Their words come from `lang/` of the asked language.
 */
final class DefaultHomeLayout
{
    private const array STEPS = ['step_measure', 'step_choose', 'step_deliver'];

    private const array TICKER = ['ticker_shipping' => 'truck', 'ticker_custom' => 'arrows-pointing-out', 'ticker_secure' => 'shield-check', 'ticker_support' => 'wrench-screwdriver'];

    private const array FEATURES = ['why_custom' => 'squares-2x2', 'why_price' => 'tag', 'why_secure' => 'shield-check', 'why_support' => 'chat-bubble-left-right'];

    /**
     * The slides the home page starts with, in the stored form of a slider block. Their words come from `lang/`; the first
     * headline is handed in, because the storefront takes it from the settings and the editor must not copy the brand into
     * content (ICR-10).
     *
     * @param  string|null  $categoryUrl  where the buttons lead; without a category the slides carry no button
     * @return array<string, mixed>
     */
    public static function slider(string $locale, ?string $categoryUrl, string $headline): array
    {
        $button = $categoryUrl === null ? [] : ['primary_label' => self::text('cta', $locale), 'primary_url' => $categoryUrl];
        $slides = [
            ['eyebrow' => self::text('eyebrow', $locale), 'title' => $headline, 'text' => (string) trans('home_slider.default.intro_text', [], $locale)],
            ['eyebrow' => self::text('steps_title', $locale), 'title' => self::text('step_measure_t', $locale), 'text' => self::text('step_measure_d', $locale)],
            ['eyebrow' => self::text('why_title', $locale), 'title' => self::text('why_custom_t', $locale), 'text' => self::text('why_custom_d', $locale)],
        ];

        return ['type' => HomeSliderBlock::TYPE, 'autoplay' => true, 'interval' => HomeSliderBlock::DEFAULT_INTERVAL, 'slides' => array_map(
            static fn (array $slide): array => ['is_enabled' => true] + $slide + $button,
            $slides,
        )];
    }

    /**
     * @return array<string, mixed>
     */
    public static function steps(string $locale): array
    {
        return ['type' => 'steps', 'title' => self::text('steps_title', $locale), 'items' => array_map(
            static fn (string $step): array => ['title' => self::text($step.'_t', $locale), 'text' => self::text($step.'_d', $locale)],
            self::STEPS,
        )];
    }

    /**
     * @return array<string, mixed>
     */
    public static function features(string $locale): array
    {
        return ['type' => 'features', 'items' => array_map(
            static fn (string $key, string $icon): array => ['icon' => $icon, 'title' => self::text($key.'_t', $locale), 'text' => self::text($key.'_d', $locale)],
            array_keys(self::FEATURES),
            array_values(self::FEATURES),
        )];
    }

    /**
     * @return array<string, mixed>
     */
    public static function callToAction(string $locale, string $url): array
    {
        return ['type' => 'cta', 'eyebrow' => self::text('cta_band_eyebrow', $locale), 'title' => self::text('cta_band_title', $locale), 'button_label' => self::text('cta', $locale), 'button_url' => $url];
    }

    /**
     * The running trust strip under the slider (spec 070). The free-shipping words carry the settings token, so the promised
     * amount is always the one the cart uses.
     *
     * @return array<string, mixed>
     */
    public static function ticker(string $locale): array
    {
        return ['type' => 'ticker', 'items' => array_map(
            static fn (string $key, string $icon): array => ['icon' => $icon, 'title' => self::text($key.'_t', $locale), 'text' => self::text($key.'_d', $locale)],
            array_keys(self::TICKER),
            array_values(self::TICKER),
        )];
    }

    /**
     * The blocks an editor can append to start from the default page.
     *
     * @param  string|null  $categoryUrl  where the closing button leads; without a category there is no closing band
     * @return list<array<string, mixed>>
     */
    public static function sections(string $locale, ?string $categoryUrl): array
    {
        return array_values(array_filter([
            self::slider($locale, $categoryUrl, (string) trans('home_slider.default.headline', [], $locale)),
            self::ticker($locale),
            self::steps($locale),
            self::features($locale),
            ['type' => 'store_reviews', 'count' => HomeSectionBlocks::DEFAULT_REVIEWS],
            $categoryUrl === null ? null : self::callToAction($locale, $categoryUrl),
        ]));
    }

    private static function text(string $key, string $locale): string
    {
        return (string) trans('store.home.'.$key, [], $locale);
    }
}
