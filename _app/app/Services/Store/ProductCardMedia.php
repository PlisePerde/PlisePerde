<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Models\Media as LibraryMedia;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Media\MediaForLocale;
use App\Services\Media\ResponsiveImages;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The picture of a product card and the alternative text of product pictures (DS image rules): the generated widths of the one
 * responsive image pipeline and an alt that names the product and its colour. Load `media`, `translations` and
 * `variants.fabricOption.translations` before a list.
 */
final readonly class ProductCardMedia
{
    public function __construct(private MediaForLocale $localized, private ResponsiveImages $images) {}

    /**
     * Null while the product has no picture with finished conversions.
     */
    public function card(Product $product, string $name, string $locale): ?ResponsiveImage
    {
        $media = $this->localized->pick($product->getMedia(Product::GALLERY_COLLECTION), $locale);
        $shown = $this->images->for($media);

        return $media instanceof Media && $shown instanceof ResponsiveImage
            ? new ResponsiveImage($shown->url, $shown->thumb, $shown->srcset, $shown->width, $shown->height, $this->alt($product, $media, $name, $locale))
            : null;
    }

    /**
     * The picture's own text in the language, else the product name; the colour of the first variant is added when neither
     * already says it.
     */
    public function alt(Product $product, Media $media, string $name, string $locale): string
    {
        $own = $media instanceof LibraryMedia ? $media->localizedText('alt', $locale) : null;
        $alt = $own ?? $name;
        $colour = $this->colour($product, $locale);

        return $colour === null || mb_stripos($alt, $colour) !== false ? $alt : $alt.', '.$colour;
    }

    private function colour(Product $product, string $locale): ?string
    {
        // A list loads this once for all products; a single product (the page, the 410 grid) loads it here.
        $product->loadMissing('variants.fabricOption.translations');
        $variant = $product->variants->sortBy(['sort_order', 'id'])->first();
        $colour = $variant instanceof ProductVariant ? $variant->fabricOption?->translated('name', $locale) : null;

        return is_string($colour) && $colour !== '' ? $colour : null;
    }
}
