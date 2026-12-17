<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Models\Media as LibraryMedia;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Media\DefaultPictures;
use App\Services\Media\MediaForLocale;
use App\Services\Media\ResponsiveImages;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The picture of a product card and the alternative text of product pictures (DS image rules): the generated widths of the one
 * responsive image pipeline and an alt that names the product and its colour. A product without a picture of its own shows the
 * default product picture of the settings (ADR-0822). Load `media`, `translations` and `variants.fabricOption.translations` before a list.
 */
final readonly class ProductCardMedia
{
    public function __construct(private MediaForLocale $localized, private ResponsiveImages $images, private DefaultPictures $defaults) {}

    /**
     * Null while neither the product nor the settings have a picture with finished conversions.
     */
    public function card(Product $product, string $name, string $locale): ?ResponsiveImage
    {
        $media = $this->localized->pick($product->getMedia(Product::GALLERY_COLLECTION), $locale);

        return $media instanceof Media ? $this->shown($product, $media, $media, $name, $locale) : $this->placeholder($product, $name, $locale);
    }

    /**
     * The default product picture, described as this product (DPX-03): its own text would name no product.
     */
    public function placeholder(Product $product, string $name, string $locale): ?ResponsiveImage
    {
        $default = $this->defaults->product();

        return $default instanceof Media ? $this->shown($product, $default, null, $name, $locale) : null;
    }

    /**
     * The picture's own text in the language, else the product name; the colour of the first variant is added when neither
     * already says it. A picture without a text of its own for the product (the default one) passes null.
     */
    public function alt(Product $product, ?Media $media, string $name, string $locale): string
    {
        $own = $media instanceof LibraryMedia ? $media->localizedText('alt', $locale) : null;
        $alt = $own ?? $name;
        $colour = $this->colour($product, $locale);

        return $colour === null || mb_stripos($alt, $colour) !== false ? $alt : $alt.', '.$colour;
    }

    private function shown(Product $product, Media $media, ?Media $described, string $name, string $locale): ?ResponsiveImage
    {
        $shown = $this->images->for($media);

        return $shown instanceof ResponsiveImage
            ? new ResponsiveImage($shown->url, $shown->thumb, $shown->srcset, $shown->width, $shown->height, $this->alt($product, $described, $name, $locale))
            : null;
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
