<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\GalleryGroup;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\Content\RichBlocks;
use App\Services\Media\MediaForLocale;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * Every picture an address shows, for the picture sitemap: the files attached to the record (product gallery, category and post cover) and the
 * library files its content blocks show (images, image-text rows, tiles, home slides). Language-specific files follow `MediaForLocale`.
 */
final readonly class SitemapPictures
{
    public function __construct(private MediaForLocale $localized) {}

    /**
     * @param  array<array-key, mixed>|null  $blocks  the content blocks of the address in this language (the stored `{v, blocks}` document or its block list)
     * @param  int|null  $socialMediaId  the picture chosen as the address's social image in the SEO panel
     * @return list<string> absolute URLs, at most `seo.sitemap.max_pictures_per_url`
     */
    public function of(Model $model, string $locale, ?array $blocks = null, ?int $socialMediaId = null): array
    {
        $own = match (true) {
            $model instanceof Product => $this->localized->ordered($model->getMedia(Product::GALLERY_COLLECTION), $locale)->all(),
            $model instanceof Category => $this->localized->ordered($model->getMedia(Category::COVER_COLLECTION), $locale)->all(),
            $model instanceof Post => $this->localized->ordered($model->getMedia(Post::COVER_COLLECTION), $locale)->all(),
            $model instanceof Page && $model->kind === Page::KIND_CORPORATE => $this->gallery($model, $locale),
            default => [],
        };

        return $this->urls([...$own, ...$this->library($blocks ?? [], $locale, $socialMediaId)]);
    }

    /**
     * The photos of the gallery page's visible groups, in the page's order (spec 095); a corporate page without groups has none.
     *
     * @return list<BaseMedia>
     */
    private function gallery(Page $page, string $locale): array
    {
        $photos = [];

        foreach ($page->galleryGroups()->where('is_visible', true)->with('media')->get() as $group) {
            array_push($photos, ...$this->localized->ordered($group->getMedia(GalleryGroup::PICTURES_COLLECTION), $locale)->all());
        }

        return $photos;
    }

    /**
     * @param  array<array-key, mixed>  $blocks
     * @return list<BaseMedia>
     */
    private function library(array $blocks, string $locale, ?int $socialMediaId): array
    {
        /** @var list<array<string, mixed>> $list */
        $list = array_values(array_filter(is_array($blocks['blocks'] ?? null) ? $blocks['blocks'] : $blocks, is_array(...)));
        $ids = array_values(array_unique([...RichBlocks::mediaIds($list), ...($socialMediaId === null ? [] : [$socialMediaId])]));

        if ($ids === []) {
            return [];
        }

        $found = Media::query()->whereIn('id', $ids)->get()->keyBy('id');
        $ordered = [];

        foreach ($ids as $id) {
            $media = $found->get($id);

            if ($media instanceof BaseMedia) {
                array_push($ordered, ...$this->localized->ordered([$media], $locale)->all());
            }
        }

        return $ordered;
    }

    /**
     * @param  list<BaseMedia>  $files
     * @return list<string>
     */
    private function urls(array $files): array
    {
        $urls = [];

        foreach ($files as $media) {
            if (str_starts_with((string) $media->mime_type, 'image/')) {
                $urls[$media->getFullUrl()] = true;
            }
        }

        return array_slice(array_keys($urls), 0, config()->integer('seo.sitemap.max_pictures_per_url'));
    }
}
