<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Data\Media\ResponsiveImage;
use App\Models\Media as LibraryMedia;
use App\Services\Cache\RequestMemo;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Turns a library file into what a storefront `<img>` needs. Only finished conversions are shown: while the queue has not made
 * them (or the job failed) the file is left out rather than serving the heavy original (content-media.md, edge cases).
 */
final class ResponsiveImages
{
    private const string PREFERRED = 'medium';

    private const string THUMB = 'small';

    /** Assumed edge when the stored file carries no size (uploaded before sizes were recorded). */
    private const int UNKNOWN_EDGE = 960;

    /** The translated column that names a record: products, categories and options have a name, pages, posts and banners a title. */
    private const array OWNER_NAME_FIELDS = ['name', 'title'];

    /**
     * The same picture stands on a page many times (the default product picture, a product in several lists), so it is worked out once
     * per request and language. A changed file has another time of change.
     */
    public function for(?Media $media): ?ResponsiveImage
    {
        if (! $media instanceof Media) {
            return null;
        }

        $key = 'responsive-image:'.$media->getKey().':'.($media->updated_at?->getTimestamp() ?? 0).':'.app()->getLocale();

        return $media->exists ? app(RequestMemo::class)->remember($key, fn (): ?ResponsiveImage => $this->build($media)) : $this->build($media);
    }

    private function build(Media $media): ?ResponsiveImage
    {
        $widths = $this->generated($media);

        if ($widths === []) {
            return null;
        }

        $asStored = $this->isShownAsStored($media);
        $shown = isset($widths[self::PREFERRED]) ? self::PREFERRED : array_key_last($widths);
        $candidates = [];

        foreach ($widths as $name => $width) {
            $candidates[] = $media->getUrl($name).' '.$width.'w';
        }

        [$width, $height] = $asStored ? $this->originalSize($media) : $this->size($media, $widths[$shown]);

        // A picture of a readable folder is stored at its shown size, so the file itself is the largest version.
        if ($asStored) {
            $candidates[] = $media->getUrl().' '.$width.'w';
        }

        return new ResponsiveImage(
            $asStored ? $media->getUrl() : $media->getUrl($shown),
            $media->getUrl(isset($widths[self::THUMB]) ? self::THUMB : $shown),
            implode(', ', $candidates),
            $width,
            $height,
            $media instanceof LibraryMedia ? $this->altText($media, app()->getLocale()) : '',
            $media instanceof LibraryMedia ? ($media->localizedText('title', app()->getLocale()) ?? '') : '',
        );
    }

    /**
     * The one place a storefront picture gets its alt text (content-media.md, edge case "alt missing in one language"): the alt the
     * editor wrote for the page's language, else the file's title in that language, else the name of the record the file belongs to
     * in that language. Another language's text is never borrowed; a library file without a record of its own stays empty.
     */
    private function altText(LibraryMedia $media, string $locale): string
    {
        return $media->localizedText('alt', $locale) ?? $media->localizedText('title', $locale) ?? $this->ownerName($media, $locale);
    }

    /**
     * Read only when the editor wrote neither alt nor title in the language (the missing-alt report lists such files), so the
     * explicit loads below do not run for a normal page.
     */
    private function ownerName(LibraryMedia $media, string $locale): string
    {
        $owner = $media->loadMissing('model')->getRelation('model');

        if (! $owner instanceof Model || ! method_exists($owner, 'translation')) {
            return '';
        }

        $translation = $owner->loadMissing('translations')->translation($locale);

        if (! $translation instanceof Model) {
            return '';
        }

        foreach (self::OWNER_NAME_FIELDS as $field) {
            $name = $translation->getAttribute($field);

            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        }

        return '';
    }

    /**
     * @return array{int, int}
     */
    private function originalSize(Media $media): array
    {
        $width = $media->getCustomProperty('width');
        $height = $media->getCustomProperty('height');

        return is_int($width) && is_int($height) && $width > 0 && $height > 0 ? [$width, $height] : [self::UNKNOWN_EDGE, self::UNKNOWN_EDGE];
    }

    private function isShownAsStored(Media $media): bool
    {
        return $this->folders()->for($media->model_type, $media->collection_name) !== null;
    }

    private function folders(): ReadableFolders
    {
        return app(ReadableFolders::class);
    }

    /**
     * @return array<string, int> finished conversion name => configured width, narrowest first
     */
    private function generated(Media $media): array
    {
        $widths = [];

        foreach ($this->folders()->conversions($media->model_type, $media->collection_name) as $name => $width) {
            if ($media->hasGeneratedConversion($name)) {
                $widths[$name] = $width;
            }
        }

        asort($widths);

        return $widths;
    }

    /**
     * @return array{int, int}
     */
    private function size(Media $media, int $conversionWidth): array
    {
        $width = $media->getCustomProperty('width');
        $height = $media->getCustomProperty('height');

        if (! is_int($width) || ! is_int($height) || $width < 1 || $height < 1) {
            return [self::UNKNOWN_EDGE, self::UNKNOWN_EDGE];
        }

        return [$conversionWidth, max(1, (int) round($conversionWidth * $height / $width))];
    }
}
