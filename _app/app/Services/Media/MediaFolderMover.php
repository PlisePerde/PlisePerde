<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * Moves the files still in a uuid folder (`/media/{uuid}/…`, the layout before ADR-0812) into the readable folder their path
 * generator names now, with every conversion and responsive version. A name another file of that folder holds gets a number.
 * Nothing is lost: each file is copied and compared byte for byte before the record changes, and the uuid folder is removed only
 * after that; a run stopped half way leaves the old folder in place and the next run picks it up again. The old addresses answer
 * 301 through `MovedMediaFileController`.
 */
final readonly class MediaFolderMover
{
    private const string CONVERSIONS = 'conversions/';

    private const string RESPONSIVE = 'responsive/';

    private const string UUID_FOLDER = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    /** The private disk and folder a uuid folder no record uses is kept in, out of the public media folder. */
    private const string ARCHIVE_DISK = 'local';

    private const string ARCHIVE_FOLDER = 'media-archive/';

    public function __construct(private ReadableFolders $folders) {}

    /**
     * @return int how many files left a uuid folder
     */
    public function moveAll(): int
    {
        $moved = 0;

        Media::query()->orderBy('id')->each(function (Media $media) use (&$moved): void {
            $moved += $this->move($media) ? 1 : 0;
        });

        return $moved;
    }

    /**
     * Uuid folders no record uses any more (files of deleted records, versions left behind by an earlier move) leave the public
     * media folder for the private archive, copied and compared first; nothing is deleted outright.
     *
     * @param  string  $mediaDisk  the disk the library writes to
     * @return int how many folders were archived
     */
    public function archiveLeftovers(string $mediaDisk): int
    {
        $disk = Storage::disk($mediaDisk);
        $archive = Storage::disk(self::ARCHIVE_DISK);
        $archived = 0;

        foreach ($disk->directories() as $directory) {
            if (preg_match(self::UUID_FOLDER, $directory) !== 1 || $this->isInUse($directory)) {
                continue;
            }

            $files = $disk->allFiles($directory);

            foreach ($files as $file) {
                $bytes = (string) $disk->get($file);
                $archive->put(self::ARCHIVE_FOLDER.$file, $bytes);

                if ($archive->get(self::ARCHIVE_FOLDER.$file) !== $bytes) {
                    throw new RuntimeException('The archived copy of '.$file.' does not match; the folder is kept.');
                }
            }

            $disk->deleteDirectory($directory);
            $archived++;
        }

        return $archived;
    }

    /**
     * A record still keeps its file in this uuid folder (only possible before `moveAll` ran).
     */
    private function isInUse(string $uuid): bool
    {
        $media = Media::query()->where('uuid', $uuid)->first();

        return $media instanceof Media && Storage::disk($media->disk)->exists($uuid.'/'.$media->file_name);
    }

    public function move(Media $media): bool
    {
        $disk = Storage::disk($media->disk);
        $source = $media->uuid.'/';

        if (! $disk->exists($source.$media->file_name)) {
            return false;
        }

        // The folder depends on the model and the collection only, never on the file name.
        $paths = PathGeneratorFactory::create($media);
        $folder = $paths->getPath($media);
        $fileName = $this->freeName($disk, $media, $folder, (string) $disk->get($source.$media->file_name));
        $oldBase = pathinfo($media->file_name, PATHINFO_FILENAME);
        $newBase = pathinfo($fileName, PATHINFO_FILENAME);
        $copied = [];

        foreach ($disk->allFiles($media->uuid) as $file) {
            $relative = substr($file, strlen($source));
            $destination = $this->destination($relative, $folder, $paths->getPathForConversions($media), $paths->getPathForResponsiveImages($media), $oldBase, $newBase);
            $this->copy($disk, $file, $destination);
            $copied[] = $file;
        }

        $media->forceFill([
            'file_name' => $fileName,
            'responsive_images' => $this->renamedResponsiveImages($media->responsive_images, $oldBase, $newBase),
        ]);
        // The files are already in place: the package's own rename on save would look for them where they no longer are.
        $media->saveQuietly();

        $disk->delete($copied);
        $disk->deleteDirectory($media->uuid);

        return true;
    }

    /**
     * "conversions/old-medium.webp" → "{conversions path}new-medium.webp"; the original and the responsive versions likewise.
     */
    private function destination(string $relative, string $path, string $conversions, string $responsive, string $oldBase, string $newBase): string
    {
        $renamed = $oldBase === $newBase || ! str_starts_with(basename($relative), $oldBase) ? basename($relative) : $newBase.substr(basename($relative), strlen($oldBase));

        return match (true) {
            str_starts_with($relative, self::CONVERSIONS) => $conversions.$renamed,
            str_starts_with($relative, self::RESPONSIVE) => $responsive.$renamed,
            default => $path.$renamed,
        };
    }

    /**
     * A name no other record of the folder holds and no stray file on disk occupies with other bytes.
     */
    private function freeName(Filesystem $disk, Media $media, string $folder, string $bytes): string
    {
        $base = pathinfo($media->file_name, PATHINFO_FILENAME);
        $extension = pathinfo($media->file_name, PATHINFO_EXTENSION);

        for ($number = 1; ; $number++) {
            $wanted = $number === 1 ? $media->file_name : $base.'-'.$number.'.'.$extension;
            $name = $this->folders->freeName((string) $media->model_type, $media->collection_name, $wanted, (int) $media->id);

            if (! $disk->exists($folder.$name) || $disk->get($folder.$name) === $bytes) {
                return $name;
            }
        }
    }

    /**
     * A version is derived and is written over a stray file; the copy is read back before the original may go.
     */
    private function copy(Filesystem $disk, string $from, string $to): void
    {
        $bytes = (string) $disk->get($from);

        $disk->put($to, $bytes);

        if ($disk->get($to) !== $bytes) {
            throw new RuntimeException('The copy of '.$from.' at '.$to.' does not match; the original is kept.');
        }
    }

    /**
     * The responsive versions carry the file name in their own names ("old___medium_480_270.webp").
     *
     * @param  array<string, mixed>|null  $images
     * @return array<string, mixed>
     */
    private function renamedResponsiveImages(?array $images, string $oldBase, string $newBase): array
    {
        if ($images === null || $oldBase === $newBase) {
            return $images ?? [];
        }

        $json = (string) json_encode($images, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $renamed = json_decode(str_replace('"'.$oldBase.'___', '"'.$newBase.'___', $json), true);

        return is_array($renamed) ? $renamed : $images;
    }
}
