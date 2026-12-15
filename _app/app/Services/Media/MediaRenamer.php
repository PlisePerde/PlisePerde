<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Exceptions\Media\MediaException;
use App\Models\Media;

/**
 * Gives a file a new descriptive name (ICR-45). The media package renames the file and its conversions inside their readable folder;
 * a name another file of the folder holds gets a number. The old name is kept, so its address answers 301 to the current one.
 */
final readonly class MediaRenamer
{
    /** The custom property listing a file's earlier names (`RenamedMediaFileController`). */
    public const string PREVIOUS_NAMES = 'previous_names';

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

        $previous = pathinfo($media->file_name, PATHINFO_FILENAME);
        $media->name = $name;
        $fileName = $this->names->make($name, pathinfo($media->file_name, PATHINFO_EXTENSION));
        $media->file_name = $this->folders->freeName((string) $media->model_type, $media->collection_name, $fileName, (int) $media->id);
        $media->setCustomProperty(self::PREVIOUS_NAMES, $this->previousNames($media, $previous));
        $media->save();
    }

    /**
     * The names the file had before, so its old addresses keep answering with a 301 in the shared folder (ICR-45).
     *
     * @return list<string> file names without extension, the current one left out
     */
    private function previousNames(Media $media, string $previous): array
    {
        $names = $media->getCustomProperty(self::PREVIOUS_NAMES, []);
        $names = is_array($names) ? array_values(array_filter($names, is_string(...))) : [];
        $current = pathinfo($media->file_name, PATHINFO_FILENAME);

        return array_values(array_diff(array_unique([...$names, $previous]), [$current]));
    }
}
