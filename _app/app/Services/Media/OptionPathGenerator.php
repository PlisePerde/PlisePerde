<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Option;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * The certificate document of a value sits in one readable folder (`/media/certificates/tse-uygunluk-belgesi.pdf`, folder name from
 * `uploads.certificate_folder`) instead of a uuid folder, like product pictures do. Every other file of an option keeps the uuid folder.
 */
final readonly class OptionPathGenerator implements PathGenerator
{
    public function __construct(private UuidPathGenerator $uuid) {}

    public function getPath(Media $media): string
    {
        return $this->isCertificate($media) ? config()->string('uploads.certificate_folder').'/' : $this->uuid->getPath($media);
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->isCertificate($media) ? $this->getPath($media) : $this->uuid->getPathForConversions($media);
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->isCertificate($media) ? $this->getPath($media).'responsive/' : $this->uuid->getPathForResponsiveImages($media);
    }

    private function isCertificate(Media $media): bool
    {
        return $media->collection_name === Option::CERTIFICATE_COLLECTION;
    }
}
