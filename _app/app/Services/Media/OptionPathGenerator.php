<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Option;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * The certificate document of a value sits in one readable folder (`/media/certificates/tse-uygunluk-belgesi.pdf`, folder name from
 * `uploads.certificate_folder`) with no versions folder, like product pictures do. Every other file of an option goes to its named
 * folder (`/media/swatches/beyaz.webp`, `NamedFolderPathGenerator`).
 */
final readonly class OptionPathGenerator implements PathGenerator
{
    public function __construct(private NamedFolderPathGenerator $named) {}

    public function getPath(Media $media): string
    {
        return $this->isCertificate($media) ? config()->string('uploads.certificate_folder').'/' : $this->named->getPath($media);
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->isCertificate($media) ? $this->getPath($media) : $this->named->getPathForConversions($media);
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->isCertificate($media) ? $this->getPath($media).'responsive/' : $this->named->getPathForResponsiveImages($media);
    }

    private function isCertificate(Media $media): bool
    {
        return $media->collection_name === Option::CERTIFICATE_COLLECTION;
    }
}
