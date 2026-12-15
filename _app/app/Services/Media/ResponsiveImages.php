<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Data\Media\ResponsiveImage;
use App\Models\Media as LibraryMedia;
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

    public function for(?Media $media): ?ResponsiveImage
    {
        if (! $media instanceof Media) {
            return null;
        }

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
            // The alt text and the title the editor wrote in the library for the page's language; empty while there is none (never borrowed).
            $media instanceof LibraryMedia ? ($media->localizedText('alt', app()->getLocale()) ?? '') : '',
            $media instanceof LibraryMedia ? ($media->localizedText('title', app()->getLocale()) ?? '') : '',
        );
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
