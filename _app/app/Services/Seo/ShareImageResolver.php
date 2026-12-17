<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Data\Seo\ShareImage;
use App\Models\Category;
use App\Models\GalleryGroup;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Post;
use App\Models\Product;
use App\Services\Catalog\PrimaryCategory;
use App\Services\Content\HomeSliderBlock;
use App\Services\Media\MediaForLocale;
use App\Services\Pwa\PwaIcons;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * The share picture of a page (SEO-32): the editor's picture, else the content's own main image, else the primary category's
 * image, else the shop default (the chosen picture, the logo or the generated app icon). The version made for the page's language wins (`media.locale`, ICR-51).
 */
final class ShareImageResolver
{
    private const string GALLERY = 'gallery';

    private const string COVER = 'cover';

    /** @var array<string, Collection<int, Media>> pictures already read in this request (the meta tags and the product JSON-LD ask for the same one) */
    private array $pictures = [];

    private ?Request $picturesOf = null;

    public function __construct(private readonly SeoSettings $seo, private readonly GeneralSettings $general, private readonly MediaForLocale $localized, private readonly PrimaryCategory $primaryCategory, private readonly PwaIcons $icons, private readonly StoreHead $head, private readonly GeneratedShareImage $generated) {}

    public function resolve(?int $chosenMediaId, ?SeoTarget $target, string $locale, string $fallbackAlt): ?ShareImage
    {
        $media = $this->chosen($chosenMediaId) ?? $this->contentImage($target, $locale);

        if ($media instanceof BaseMedia) {
            return new ShareImage($this->absolute($media->getFullUrl()), $this->alt($media, $locale, $fallbackAlt));
        }

        $default = $this->defaultImage();

        return $default === null ? null : new ShareImage($default, $fallbackAlt);
    }

    public function chosen(?int $mediaId): ?BaseMedia
    {
        $media = $mediaId === null ? null : Media::query()->notTrashed()->find($mediaId);

        return $media instanceof BaseMedia ? $media : null;
    }

    /**
     * The main image of the content itself (a product's gallery, a category's or post's cover, a gallery page's first photo, the home
     * page's first slide), then (for a product) its primary category's cover.
     */
    public function contentImage(?SeoTarget $target, string $locale): ?BaseMedia
    {
        if (! $target instanceof SeoTarget) {
            return null;
        }

        if ($target->column === 'category_id') {
            return $this->first(Category::class, (int) $target->value, self::COVER, $locale);
        }

        if ($target->column === 'post_id') {
            return $this->first(Post::class, (int) $target->value, Post::COVER_COLLECTION, $locale);
        }

        if ($target->column === 'page_id') {
            // A page with photo groups (the Gallery page, spec 095) is shared with its first photo; any other page has no picture of its own.
            $group = GalleryGroup::query()->where('page_id', (int) $target->value)->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->value('id');

            return $group === null ? null : $this->first(GalleryGroup::class, (int) $group, GalleryGroup::PICTURES_COLLECTION, $locale);
        }

        if ($target->column === 'route_key' && $target->value === SeoTarget::ROUTE_HOME) {
            return $this->homePicture($locale);
        }

        if ($target->column !== 'product_id') {
            return null;
        }

        $own = $this->first(Product::class, (int) $target->value, self::GALLERY, $locale);

        if ($own instanceof BaseMedia) {
            return $own;
        }

        $categoryId = $this->primaryCategory->idOf((int) $target->value);

        return $categoryId === null ? null : $this->first(Category::class, $categoryId, self::COVER, $locale);
    }

    /**
     * The home page is shared with the picture its slider opens with (in the language shown): a photo of the product, where the
     * shop-wide card only repeats the brand.
     */
    private function homePicture(string $locale): ?BaseMedia
    {
        $stored = PageTranslation::query()->whereIn('page_id', Page::query()->select('id')->where('kind', Page::KIND_HOME))->where('locale', $locale)->value('content_blocks');
        $document = is_string($stored) ? json_decode($stored, true) : $stored;

        foreach (is_array($document) ? (array) ($document['blocks'] ?? []) : [] as $block) {
            if (! is_array($block) || ($block['type'] ?? null) !== HomeSliderBlock::TYPE) {
                continue;
            }

            foreach ((array) ($block['slides'] ?? []) as $slide) {
                if (is_array($slide) && ($slide['is_enabled'] ?? true) !== false && is_int($slide['media_id'] ?? null)) {
                    return $this->chosen($slide['media_id']);
                }
            }
        }

        return null;
    }

    /**
     * The shop-wide share picture: an absolute address, a file uploaded in the settings (media disk) or a public file.
     */
    public function defaultImage(): ?string
    {
        $default = trim((string) $this->seo->default_og_image);

        if ($default === '') {
            // No share picture chosen: the 1200x630 picture drawn from the brand data, then the logo and the app icon, so a shared link is never picture-less.
            $fallback = $this->generated->url() ?? $this->head->brandFileUrl($this->general->logo) ?? $this->icons->largestSrc();

            return $fallback === null ? null : $this->absolute($fallback);
        }

        if (str_starts_with($default, 'http')) {
            return $default;
        }

        $disk = Storage::disk(config()->string('pwa.disk'));

        return ! str_starts_with($default, '/') && $disk->exists($default) ? url($disk->url($default)) : rtrim($this->general->site_url, '/').'/'.ltrim($default, '/');
    }

    /**
     * @param  class-string<Post|Product|Category|GalleryGroup>  $model
     */
    private function first(string $model, int $id, string $collection, string $locale): ?BaseMedia
    {
        $request = request();

        if ($this->picturesOf !== $request) {
            $this->pictures = [];
            $this->picturesOf = $request;
        }

        // The pictures are read once per collection and picked per language: the share image asks for the page's language and the default one.
        $key = $model.':'.$id.':'.$collection;

        if (! array_key_exists($key, $this->pictures)) {
            $this->pictures[$key] = Media::query()->where('model_type', new $model()->getMorphClass())->where('model_id', $id)->where('collection_name', $collection)
                ->where('mime_type', 'like', 'image/%')->orderBy('order_column')->orderBy('id')->get();
        }

        return $this->localized->pick($this->pictures[$key], $locale);
    }

    private function absolute(string $url): string
    {
        return str_starts_with($url, 'http') ? $url : rtrim($this->general->site_url, '/').'/'.ltrim($url, '/');
    }

    private function alt(BaseMedia $media, string $locale, string $fallback): string
    {
        // The library keeps one text per language (ICR-15).
        $alt = $media instanceof Media ? $media->localizedText('alt', $locale) : null;

        return $alt ?? $fallback;
    }
}
