<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\Media\ReadableFolders;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Standard image conversions (thumbnail, small, medium, large) as WebP for every media collection of a model; the pictures of a
 * readable folder (`uploads.readable_folders`) take that folder's own list.
 * The models implement Spatie\MediaLibrary\HasMedia.
 */
trait HasStandardMedia
{
    use InteractsWithMedia;

    public function registerMediaConversions(?Media $media = null): void
    {
        // A picture of a readable folder is shown as stored and only needs its small versions.
        $conversions = $media instanceof Media ? app(ReadableFolders::class)->conversions($media->model_type, $media->collection_name) : app(ReadableFolders::class)->conversions(null, '');

        foreach ($conversions as $name => $width) {
            $this->addMediaConversion($name)->width($width)->format('webp');
        }
    }
}
