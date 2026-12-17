<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Models\GalleryGroup;
use App\Models\Page;
use App\Services\Localization\TurkishText;
use App\Services\Media\MediaForLocale;
use App\Services\Media\ResponsiveImages;

/**
 * The picture groups the gallery page shows in a language (spec 095): visible groups in the page's order, each with its name (the main
 * language's when this one has none yet), an anchor key and the pictures made for the language or for every language. A picture whose
 * small versions are not ready, and a group left without pictures, are not shown.
 */
final readonly class GalleryGroups
{
    public function __construct(private MediaForLocale $forLocale, private ResponsiveImages $images, private TurkishText $text) {}

    /**
     * @return list<array{key: string, name: string, count: int, pictures: list<ResponsiveImage>}>
     */
    public function forPage(Page $page, string $locale): array
    {
        $groups = [];

        foreach ($page->galleryGroups()->where('is_visible', true)->with(['translations', 'media'])->get() as $group) {
            $pictures = $this->pictures($group, $locale);
            $name = trim((string) $group->translatedOrDefault('name', $locale));

            if ($pictures === [] || $name === '') {
                continue;
            }

            $groups[] = ['key' => $this->text->slug($name, $locale), 'name' => $name, 'count' => count($pictures), 'pictures' => $pictures];
        }

        return $groups;
    }

    /**
     * @return list<ResponsiveImage>
     */
    private function pictures(GalleryGroup $group, string $locale): array
    {
        $pictures = [];

        foreach ($this->forLocale->ordered($group->getMedia(GalleryGroup::PICTURES_COLLECTION), $locale) as $media) {
            $image = $this->images->for($media);

            if ($image !== null) {
                $pictures[] = $image;
            }
        }

        return $pictures;
    }
}
