<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Models\Media;
use App\Services\Content\DefaultHomeLayout;
use App\Services\Content\HomeSliderBlock;
use App\Services\Content\LinkTarget;
use App\Services\Media\ResponsiveImages;
use App\Settings\GeneralSettings;
use Illuminate\Support\Collection;

/**
 * What the home slider draws (spec 065 D): from a stored slider block, or the default slides with the running campaign in
 * front. Switched-off slides are left out; a picture in the bin or still without conversions is not drawn.
 *
 * @phpstan-type Button array{label: string, url: string, external: bool, banner: string|null}
 * @phpstan-type Slide array{eyebrow: string|null, title: string, text: string|null, buttons: list<Button>, image: ResponsiveImage|null, mobile: ResponsiveImage|null, alt: string, video: string|null}
 * @phpstan-type Slider array{autoplay: bool, interval: int, slides: list<Slide>}
 */
final readonly class HomeSlides
{
    private const int MILLISECONDS = 1000;

    public function __construct(private GeneralSettings $general, private ResponsiveImages $images) {}

    /**
     * @param  array<string, mixed>  $block  a stored slider block
     * @return Slider|null null when no slide is switched on
     */
    public function fromBlock(array $block, string $locale): ?array
    {
        $stored = array_values(array_filter(
            (array) ($block['slides'] ?? []),
            static fn (mixed $slide): bool => is_array($slide) && (bool) ($slide['is_enabled'] ?? true) && is_string($slide['title'] ?? null) && $slide['title'] !== '',
        ));

        if ($stored === []) {
            return null;
        }

        $media = Media::query()->notTrashed()->whereKey(HomeSliderBlock::mediaIds(['slides' => $stored]))->get()->keyBy('id');

        return [
            'autoplay' => (bool) ($block['autoplay'] ?? true),
            'interval' => HomeSliderBlock::interval($block['interval'] ?? null) * self::MILLISECONDS,
            'slides' => array_map(fn (array $slide): array => $this->slide($slide, $media, $locale), $stored),
        ];
    }

    /**
     * The slider of a home page nobody has built yet. The running campaign, if any, is the first slide.
     *
     * @param  array{banner: string, eyebrow: string|null, title: string, body: string|null, buttons: list<array{label: string, url: string, external: bool}>, image: ResponsiveImage|null, image_alt: string, video: string|null}|null  $campaign
     * @return Slider
     */
    public function defaults(string $locale, string $headline, ?string $categoryUrl, string $cartUrl, ?array $campaign): array
    {
        $block = DefaultHomeLayout::slider($locale, $categoryUrl, $headline);
        // A path, like every other button of the slider, so it navigates inside the page and follows the domain.
        $cart = ['label' => (string) trans('store.home.cta_cart', [], $locale), 'url' => (string) parse_url($cartUrl, PHP_URL_PATH), 'external' => false, 'banner' => null];
        $slides = [];

        foreach (array_values((array) $block['slides']) as $position => $stored) {
            $slide = $this->slide($stored, new Collection, $locale);
            $slides[] = $position === 0 ? ['buttons' => [...$slide['buttons'], $cart]] + $slide : $slide;
        }

        if ($campaign !== null) {
            array_unshift($slides, [
                'eyebrow' => $campaign['eyebrow'], 'title' => $campaign['title'], 'text' => $campaign['body'],
                'buttons' => array_map(static fn (array $button): array => $button + ['banner' => $campaign['banner']], $campaign['buttons']),
                'image' => $campaign['image'], 'mobile' => null, 'alt' => $campaign['image_alt'], 'video' => $campaign['video'],
            ]);
        }

        return ['autoplay' => (bool) $block['autoplay'], 'interval' => HomeSliderBlock::interval($block['interval']) * self::MILLISECONDS, 'slides' => $slides];
    }

    /**
     * @param  array<string, mixed>  $slide
     * @param  Collection<array-key, Media>  $media
     * @return Slide
     */
    private function slide(array $slide, Collection $media, string $locale): array
    {
        $desktop = $media->get((int) ($slide['media_id'] ?? 0));
        $mobile = $media->get((int) ($slide['mobile_media_id'] ?? 0));
        $buttons = [];

        foreach (HomeSliderBlock::BUTTONS as $button) {
            $label = $slide[$button.'_label'] ?? null;
            $url = $slide[$button.'_url'] ?? null;

            if (is_string($label) && $label !== '' && is_string($url) && LinkTarget::isValid($url)) {
                $buttons[] = ['label' => $label, 'url' => $url, 'external' => LinkTarget::isExternal($url), 'banner' => null];
            }
        }

        $image = $this->original($desktop);
        $narrow = $this->original($mobile);

        return [
            'eyebrow' => isset($slide['eyebrow']) ? (string) $slide['eyebrow'] : null,
            'title' => str_replace(HomeSliderBlock::BRAND_PLACEHOLDER, $this->general->brand_slogan[$locale] ?? $this->general->brand_name, (string) $slide['title']),
            'text' => isset($slide['text']) ? (string) $slide['text'] : null,
            'buttons' => $buttons,
            'image' => $image ?? $narrow,
            'mobile' => $image instanceof ResponsiveImage ? $narrow : null,
            'alt' => (string) ($slide['image_alt'] ?? ($desktop ?? $mobile)?->localizedText('alt', $locale) ?? ''),
            'video' => null,
        ];
    }

    /**
     * The slide picture as uploaded, so a wide screen gets the full quality; its smaller conversions join the `srcset`, so a phone
     * downloads the size it draws instead of the full file (a conversion as wide as the file itself would only repeat it).
     */
    private function original(?Media $media): ?ResponsiveImage
    {
        if (! $media instanceof Media) {
            return null;
        }

        $width = $media->getCustomProperty('width');
        $height = $media->getCustomProperty('height');
        $width = is_int($width) && $width > 0 ? $width : 1600;
        $height = is_int($height) && $height > 0 ? $height : 900;
        $url = $media->getUrl();
        $smaller = [];

        foreach (explode(', ', (string) $this->images->for($media)?->srcset) as $candidate) {
            if (preg_match('/^(\S+) (\d+)w$/', $candidate, $match) === 1 && (int) $match[2] < $width) {
                $smaller[] = $candidate;
            }
        }

        return new ResponsiveImage($url, $url, $smaller === [] ? '' : implode(', ', [...$smaller, $url.' '.$width.'w']), $width, $height);
    }
}
