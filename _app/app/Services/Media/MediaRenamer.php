<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Exceptions\Media\MediaException;
use App\Models\Media;

/**
 * Gives a file a new descriptive name (ICR-45). The media package moves the file and its conversions inside the same uuid folder;
 * the old address keeps working because a miss in that folder is redirected to the file's current name.
 */
final readonly class MediaRenamer
{
    public function __construct(private SeoFileName $names, private ImageUploadPolicy $policy, private ReadableFolders $folders) {}

    /**
     * @throws MediaException when the new name says nothing (ICR-39)
     */
    public function rename(Media $media, string $name): void
    {
        $name = trim($name);

        if ($name === '' || $this->policy->isMeaninglessName($name)) {
            throw MediaException::meaninglessName();
        }

        $media->name = $name;
        $fileName = $this->names->make($name, pathinfo($media->file_name, PATHINFO_EXTENSION));
        $media->file_name = $this->folders->for($media->model_type, $media->collection_name) === null ? $fileName : $this->folders->freeName((string) $media->model_type, $media->collection_name, $fileName, (int) $media->id);
        $media->save();
    }
}
