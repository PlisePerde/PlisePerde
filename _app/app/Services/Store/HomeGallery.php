<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Enums\CorporatePageKey;
use App\Models\CorporatePage;
use App\Models\GalleryGroup;
use App\Services\Content\CorporatePages;
use App\Services\Content\HomeSectionBlocks;
use App\Services\Media\MediaForLocale;
use App\Services\Media\ResponsiveImages;

/**
 * The gallery strip of the home page (spec 095, "Ana sayfa galeri bölümü"): photos of the gallery groups, mixed so that every group
 * takes a turn at the front, or the photos the editor picked in the picked order. The strip leads to the gallery page, so it is shown
 * only while that page is published and ready in the language and at least one photo is there.
 *
 * @phpstan-type Photo array{image: ResponsiveImage, group: string}
 * @phpstan-type Strip array{heading: string, intro: string|null, path: string, url: string, photos: list<Photo>}
 */
final readonly class HomeGallery
{
    public function __construct(private CorporatePages $corporate, private MediaForLocale $forLocale, private ResponsiveImages $images) {}

    /**
     * @param  array<string, mixed>  $block
     * @return Strip|null
     */
    public function resolve(array $block, string $locale): ?array
    {
        $page = $this->corporate->link(CorporatePageKey::Gallery, $locale);
        $groups = $page === null ? [] : $this->groups($locale);
        $picked = array_values(array_filter((array) ($block['media_ids'] ?? []), is_int(...)));
        $photos = $picked === [] ? $this->mixed($groups, (int) ($block['per_group'] ?? HomeSectionBlocks::DEFAULT_GALLERY_PER_GROUP)) : $this->picked($groups, $picked);

        if ($page === null || $photos === []) {
            return null;
        }

        $intro = is_string($block['intro'] ?? null) && trim($block['intro']) !== '' ? trim($block['intro']) : $page['summary'];

        return ['heading' => is_string($block['title'] ?? null) && trim($block['title']) !== '' ? trim($block['title']) : $page['name'], 'intro' => $intro, 'path' => $page['path'], 'url' => $page['url'], 'photos' => $photos];
    }

    /**
     * The visible groups of the gallery page in its order, each with its name and its photos made for this language, keyed by media id.
     *
     * @return list<array{name: string, photos: array<int, ResponsiveImage>}>
     */
    private function groups(string $locale): array
    {
        $pageId = CorporatePage::query()->where('corporate_key', CorporatePageKey::Gallery->value)->value('page_id');
        $groups = [];

        foreach (GalleryGroup::query()->where('page_id', $pageId)->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->with(['translations', 'media'])->get() as $group) {
            $name = trim((string) $group->translatedOrDefault('name', $locale));
            $photos = [];

            foreach ($this->forLocale->ordered($group->getMedia(GalleryGroup::PICTURES_COLLECTION), $locale) as $media) {
                $image = $this->images->for($media);

                if ($image !== null) {
                    $photos[(int) $media->getKey()] = $image;
                }
            }

            if ($name !== '' && $photos !== []) {
                $groups[] = ['name' => $name, 'photos' => $photos];
            }
        }

        return $groups;
    }

    /**
     * The first photos of every group, round by round; each round starts one group later, so the large tiles of the strip, which fall
     * on the first photo of a round, show a different group each time.
     *
     * @param  list<array{name: string, photos: array<int, ResponsiveImage>}>  $groups
     * @return list<Photo>
     */
    private function mixed(array $groups, int $perGroup): array
    {
        $count = count($groups);
        $lists = array_map(static fn (array $group): array => array_values($group['photos']), $groups);
        $photos = [];

        for ($round = 0; $round < $perGroup; $round++) {
            for ($turn = 0; $turn < $count; $turn++) {
                $index = ($round + $turn) % $count;
                $image = $lists[$index][$round] ?? null;

                if ($image instanceof ResponsiveImage) {
                    $photos[] = ['image' => $image, 'group' => $groups[$index]['name']];
                }
            }
        }

        return $photos;
    }

    /**
     * The photos the editor picked, in the picked order; one that left the gallery (deleted, hidden group) is skipped.
     *
     * @param  list<array{name: string, photos: array<int, ResponsiveImage>}>  $groups
     * @param  list<int>  $picked
     * @return list<Photo>
     */
    private function picked(array $groups, array $picked): array
    {
        $photos = [];

        foreach ($picked as $id) {
            foreach ($groups as $group) {
                if (isset($group['photos'][$id])) {
                    $photos[] = ['image' => $group['photos'][$id], 'group' => $group['name']];
                }
            }
        }

        return $photos;
    }
}
