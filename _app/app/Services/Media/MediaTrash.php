<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Exceptions\Media\MediaException;
use App\Models\Media;
use App\Models\MediaLibraryItem;
use App\Services\Audit\AuditLogger;

/**
 * Soft delete of media (ICR-49, ICR-50): deleting only moves a file to the bin; the permanent delete is a separate step that
 * works on a file in the bin and refuses one that is still used, so no storefront page is left with a broken image.
 */
final readonly class MediaTrash
{
    public function __construct(private MediaUsage $usage, private AuditLogger $audit) {}

    /**
     * A file that is still used stays out of the bin: the storefront hides binned files, so trashing it would break the page that
     * shows it (the same count the permanent delete reads, ICR-46). A file owned by a record is managed on that record.
     *
     * @throws MediaException
     */
    public function trash(Media $media): void
    {
        if ($this->usage->count($media) > 0) {
            throw MediaException::inUse();
        }

        $media->forceFill(['trashed_at' => now()])->save();
        $this->record('trashed', $media);
    }

    public function restore(Media $media): void
    {
        // A file that is not in the bin has nothing to restore; no entry is written for a change that did not happen (TD-243).
        if ($media->trashed_at === null) {
            return;
        }

        $media->forceFill(['trashed_at' => null])->save();
        $this->record('restored', $media);
    }

    /**
     * @throws MediaException
     */
    public function deleteForever(Media $media): void
    {
        if ($media->trashed_at === null) {
            throw MediaException::notInTrash();
        }

        if ($this->usage->count($media) > 0) {
            throw MediaException::inUse();
        }

        $owner = $media->model;
        $this->record('deleted_forever', $media);
        $media->delete();

        if ($owner instanceof MediaLibraryItem && $owner->media()->count() === 0) {
            $owner->delete();
        }
    }

    private function record(string $event, Media $media): void
    {
        $this->audit->record('media', $event, 'Media '.$event, ['key' => $media->getKey(), 'file_name' => $media->file_name], $media);
    }
}
