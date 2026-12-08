<?php

declare(strict_types=1);

namespace App\Services\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Blog covers and product pictures sit in one readable folder (`/media/products/beyaz-plise-perde-forte-1.webp`, the small
 * versions beside it) instead of a uuid folder; the folder names come from `uploads.readable_folders`. Any other file of
 * these models keeps the uuid folder.
 */
final readonly class ReadableFolderPathGenerator implements PathGenerator
{
    public function __construct(private ReadableFolders $folders, private UuidPathGenerator $uuid) {}

    public function getPath(Media $media): string
    {
        $folder = $this->folders->for($media->model_type, $media->collection_name);

        return $folder === null ? $this->uuid->getPath($media) : $folder['folder'].'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->folders->for($media->model_type, $media->collection_name) === null ? $this->uuid->getPathForConversions($media) : $this->getPath($media);
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->folders->for($media->model_type, $media->collection_name) === null ? $this->uuid->getPathForResponsiveImages($media) : $this->getPath($media).'responsive/';
    }
}
