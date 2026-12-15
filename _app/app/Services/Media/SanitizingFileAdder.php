<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media as MediaModel;
use App\Services\Security\ImageReencoder;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\RemoteFile;

/**
 * The one door into the media library (SEC-51, GVN-11): whatever adds a file (Filament upload fields, the library screen, code),
 * a picture is decoded and written again as WebP before it is stored, so EXIF/GPS data and embedded payloads never reach the
 * disk, not even for a moment. A picture type that cannot be re-encoded (GIF, SVG, HEIC, TIFF…) is refused. Other files pass.
 */
final class SanitizingFileAdder extends FileAdder
{
    private const string IMAGE_PREFIX = 'image/';

    public function __construct(?Filesystem $filesystem, private readonly ImageReencoder $images)
    {
        parent::__construct($filesystem);
    }

    public function toMediaCollection(string $collectionName = 'default', string $diskName = ''): Media
    {
        $folder = $this->subject instanceof HasMedia ? app(ReadableFolders::class)->for($this->subject->getMorphClass(), $collectionName) : null;
        $source = $this->readSource();
        $isImage = $source !== null && str_starts_with((string) new \finfo(FILEINFO_MIME_TYPE)->buffer($source), self::IMAGE_PREFIX);

        if ($this->subject instanceof HasMedia) {
            // Every file shares a readable folder (ICR-37); a picture is stored as WebP, so its free name is looked for under the name it will really have.
            $name = $isImage ? pathinfo($this->fileName, PATHINFO_FILENAME).'.webp' : $this->fileName;
            $this->fileName = app(ReadableFolders::class)->freeName($this->subject->getMorphClass(), $collectionName, $name);
        }

        if (! $isImage) {
            return parent::toMediaCollection($collectionName, $diskName);
        }

        $clean = $this->images->toWebp($source, $folder['max_edge'] ?? null);
        $original = $this->file;
        $originalPath = $this->pathToFile;
        $keepOriginal = $this->preserveOriginal;

        $temporary = (string) tempnam(sys_get_temp_dir(), 'media');
        file_put_contents($temporary, $clean);

        $this->file = $temporary;
        $this->pathToFile = $temporary;
        $this->fileSize = strlen($clean);
        $this->fileName = pathinfo($this->fileName, PATHINFO_FILENAME).'.webp';
        // The temporary copy is ours: the library removes it after storing it.
        $this->preserveOriginal = false;

        try {
            $media = parent::toMediaCollection($collectionName, $diskName);
        } catch (\Throwable $exception) {
            // The library only removes the temporary copy after a successful store.
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw $exception;
        }

        if ($folder !== null && $media instanceof MediaModel) {
            // Filed in the library folder whoever uploads it (the record's form or the library), so the media screen shows it there.
            $media->forceFill(['folder_id' => app(MediaFolders::class)->root($folder['library_folder'])->id])->save();
        }

        if (! $keepOriginal) {
            $this->discardOriginal($original, $originalPath);
        }

        return $media;
    }

    /**
     * The bytes of the file about to be added, or null when there is nothing to read here (the parent reports that).
     */
    private function readSource(): ?string
    {
        if ($this->file instanceof RemoteFile) {
            return Storage::disk($this->file->getDisk())->get($this->file->getKey());
        }

        if ($this->pathToFile === '' || ! is_file($this->pathToFile) || (int) filesize($this->pathToFile) > config()->integer('media-library.max_file_size')) {
            return null;
        }

        return (string) file_get_contents($this->pathToFile);
    }

    private function discardOriginal(mixed $original, string $originalPath): void
    {
        if ($original instanceof RemoteFile) {
            Storage::disk($original->getDisk())->delete($original->getKey());
        } elseif (is_file($originalPath)) {
            unlink($originalPath);
        }
    }
}
