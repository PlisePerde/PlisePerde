<?php

declare(strict_types=1);

namespace App\Services\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Every media file lives in its own uuid folder so SEO file names never collide and the address is /media/{uuid}/{file} (ICR-37).
 */
final class UuidPathGenerator implements PathGenerator
{
    public function getPath(Media $media): string
    {
        return $media->uuid.'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $media->uuid.'/conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $media->uuid.'/responsive/';
    }
}
