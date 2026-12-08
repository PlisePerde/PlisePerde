<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Models\Banner;
use App\Models\BannerTranslation;
use App\Services\Content\LinkTarget;
use App\Services\Media\ResponsiveImages;
use App\Services\Routing\SiteUrl;
use Illuminate\Support\Facades\Storage;

/**
 * The campaign area of the home page (design brief 7.1): the first active banner of the placement, inside its schedule and ready
 * in the visitor's language. Null when there is none, so the home page shows its default area. The image of the language wins over
 * the shared one (SCN-12).
 */
final readonly class HomeCampaign
{
    public function __construct(private ResponsiveImages $images) {}

    /**
     * @return array{banner: string, eyebrow: ?string, title: string, body: ?string, buttons: list<array{label: string, url: string, external: bool}>, image: ?ResponsiveImage, image_alt: string, video: ?string}|null
     */
    public function for(string $locale): ?array
    {
        $banner = $this->selected($locale);

        return $banner instanceof Banner ? $this->preview($banner, $locale) : null;
    }

    /**
     * The one campaign visitors of a language see now.
     */
    public function selected(string $locale): ?Banner
    {
        $now = now();
        $banners = Banner::query()->with('translations')->where('placement_key', Banner::HOME_CAMPAIGN)->where('is_active', true)
            ->where(static fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(static fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->orderBy('sort_order')->orderBy('id')->get();

        foreach ($banners as $banner) {
            $translation = $banner->translation($locale);

            if ($translation instanceof BannerTranslation && $translation->is_ready) {
                return $banner;
            }
        }

        return null;
    }

    /**
     * One campaign as it would look in a language, ready or not; for the panel preview only.
     *
     * @return array{banner: string, eyebrow: ?string, title: string, body: ?string, buttons: list<array{label: string, url: string, external: bool}>, image: ?ResponsiveImage, image_alt: string, video: ?string}|null
     */
    public function preview(Banner $banner, string $locale): ?array
    {
        $translation = $banner->translation($locale);

        return $translation instanceof BannerTranslation ? $this->card($banner, $translation, $locale) : null;
    }

    /**
     * @return array{banner: string, eyebrow: ?string, title: string, body: ?string, buttons: list<array{label: string, url: string, external: bool}>, image: ?ResponsiveImage, image_alt: string, video: ?string}
     */
    private function card(Banner $banner, BannerTranslation $translation, string $locale): array
    {
        $buttons = [];

        foreach ([[$translation->primary_label, $translation->primary_url], [$translation->secondary_label, $translation->secondary_url]] as [$label, $url]) {
            if (is_string($label) && is_string($url) && LinkTarget::isValid($url)) {
                $buttons[] = ['label' => $label, 'url' => $url, 'external' => LinkTarget::isExternal($url)];
            }
        }

        $media = $banner->getFirstMedia(Banner::collectionFor($locale)) ?? $banner->getFirstMedia(Banner::SHARED_IMAGE);
        $media = $media?->getAttribute('trashed_at') === null ? $media : null;

        return [
            'banner' => $banner->public_id, 'eyebrow' => $translation->eyebrow, 'title' => $translation->title, 'body' => $translation->body, 'buttons' => $buttons,
            'image' => $this->images->for($media), 'image_alt' => $translation->image_alt ?? $translation->title,
            'video' => $banner->video_path === null ? null : SiteUrl::ownPath(Storage::disk('public')->url($banner->video_path)),
        ];
    }
}
