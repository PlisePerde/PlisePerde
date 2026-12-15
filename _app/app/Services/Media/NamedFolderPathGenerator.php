<?php

declare(strict_types=1);

namespace App\Services\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * A file sits in the readable folder of its model and collection (`uploads.named_folders`): `/media/library/plise-perde.webp`,
 * its versions in `conversions/` and `responsive/` beside it. No address names a uuid folder (ICR-37, ADR-0812); the shared
 * folder keeps names apart by numbering a taken one (`ReadableFolders::freeName`).
 */
final readonly class NamedFolderPathGenerator implements PathGenerator
{
    public function __construct(private ReadableFolders $folders) {}

    public function getPath(Media $media): string
    {
        return $this->folders->folderOf($media->model_type, $media->collection_name).'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->getPath($media).'conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->getPath($media).'responsive/';
    }
}
