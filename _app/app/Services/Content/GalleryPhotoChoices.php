<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\GalleryGroup;
use App\Models\Media;

/**
 * The gallery photos an editor may put on the home page (admin-home-gallery.md): every photo of every gallery group with its small
 * picture, the group's name and the photo's description in the panel language. The panel field draws them; this class only reads.
 */
final class GalleryPhotoChoices
{
    /**
     * @return list<array{id: int, thumb: string|null, group: string, alt: string}> groups in the gallery page's order, photos in their own order
     */
    public function photos(string $locale): array
    {
        $photos = [];

        foreach (GalleryGroup::query()->orderBy('page_id')->orderBy('sort_order')->orderBy('id')->with(['translations', 'media'])->get() as $group) {
            $name = trim((string) $group->translatedOrDefault('name', $locale));

            foreach ($group->getMedia(GalleryGroup::PICTURES_COLLECTION) as $media) {
                $photos[] = [
                    'id' => (int) $media->getKey(),
                    'thumb' => $media->hasGeneratedConversion('thumbnail') ? url($media->getUrl('thumbnail')) : null,
                    'group' => $name,
                    'alt' => $media instanceof Media ? trim((string) ($media->localizedText('alt', $locale) ?? '')) : '',
                ];
            }
        }

        return $photos;
    }

    public function accepts(int $mediaId): bool
    {
        return Media::query()->whereKey($mediaId)->where('model_type', new GalleryGroup()->getMorphClass())->where('collection_name', GalleryGroup::PICTURES_COLLECTION)->exists();
    }
}
