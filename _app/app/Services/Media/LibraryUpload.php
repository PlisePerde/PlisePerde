<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Exceptions\Media\MediaException;
use App\Models\Media;
use App\Models\MediaLibraryItem;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Throwable;

/**
 * Puts a file into the library without a record: an owner row, an SEO file name from the original name and its own uuid folder
 * (ICR-37). Folder and language are set at once so a batch upload lands where the staff chose.
 */
final readonly class LibraryUpload
{
    private const string FINGERPRINT = 'content_sha256';

    public function __construct(private SeoFileName $names, private ImageUploadPolicy $policy, private AuditLogger $audit, private VideoTools $video, private MediaFolders $folders) {}

    /**
     * @param  string|null  $originalName  the name the person's file had, when $file is a temporary stored copy
     * @param  string|null  $baseName  a name the staff typed; it replaces a camera or hash name that says nothing (ICR-39)
     *
     * @throws MediaException when the real type, the pixel count or the name is not acceptable (ICR-36, ICR-39)
     */
    public function store(UploadedFile|string $file, ?int $userId, ?int $folderId = null, ?string $locale = null, ?string $originalName = null, ?string $baseName = null): Media
    {
        $original = $originalName ?? ($file instanceof UploadedFile ? $file->getClientOriginalName() : basename($file));
        $extension = Str::lower(pathinfo($original, PATHINFO_EXTENSION));

        $isVideo = array_key_exists($extension, config()->array('uploads.library_video_extensions'));

        if ($extension !== '' && ! $isVideo && ! array_key_exists($extension, config()->array('uploads.extensions'))) {
            throw new InvalidArgumentException('The file type ".'.$extension.'" is not allowed in the media library.');
        }

        $name = $this->name($baseName, pathinfo($original, PATHINFO_FILENAME));
        $path = $file instanceof UploadedFile ? (string) $file->getRealPath() : $file;
        $isVideo ? $this->assertAcceptableVideo($path, $extension) : $this->assertAcceptable($path);
        // A video the staff did not put in a folder goes to the library's video folder (spec 110).
        $folderId ??= $isVideo ? $this->folders->root(config()->string('uploads.library_video_folder'))->id : null;

        // Read before the file is moved away; kept with the file so a second upload of the same content can be told.
        $fingerprint = hash_file('sha256', $file instanceof UploadedFile ? (string) $file->getRealPath() : $file);
        $item = MediaLibraryItem::query()->create(['created_by_user_id' => $userId]);

        try {
            $media = $item->addMedia($file)
                ->usingName($name)
                ->usingFileName($this->names->make($name, $extension === '' ? 'webp' : $extension))
                ->toMediaCollection(MediaLibraryItem::COLLECTION);
        } catch (Throwable $exception) {
            $item->delete();

            throw $exception;
        }

        if (! $media instanceof Media) {
            throw new LogicException('The media model must be '.Media::class.'.');
        }

        $media->setCustomProperty(self::FINGERPRINT, (string) $fingerprint);
        $media->forceFill(['folder_id' => $folderId, 'locale' => $locale])->save();
        // The row of the owner says only that an item was made; this entry names the file (TD-243).
        $this->audit->record('media', 'uploaded', 'Media uploaded', ['key' => $media->getKey(), 'file_name' => $media->file_name], $media);

        if ($isVideo) {
            $this->describeVideo($media, $path, $name, $userId, $folderId, $locale);
        }

        return $media;
    }

    /**
     * The length and size of a video and its cover picture, kept with the file: the cover is a picture of the library in the same
     * folder and the video points to it. Without ffmpeg nothing is added and the video's form asks for a cover and a length.
     */
    private function describeVideo(Media $media, string $path, string $name, ?int $userId, ?int $folderId, ?string $locale): void
    {
        $facts = $this->video->probe($path);

        if ($facts === null) {
            return;
        }

        $media->setCustomProperty('duration_seconds', $facts['duration_seconds']);
        $media->setCustomProperty('width', $facts['width']);
        $media->setCustomProperty('height', $facts['height']);
        $frame = $this->video->frame($path, $facts['duration_seconds']);

        if ($frame !== null) {
            try {
                $poster = $this->store($frame, $userId, $folderId, $locale, Str::slug($name).'-kapak.jpg', $name.' Kapak');
                $media->setCustomProperty('poster_media_id', $poster->id);
            } catch (Throwable $exception) {
                report($exception);
            } finally {
                @unlink($frame);
            }
        }

        $media->save();
    }

    /**
     * The library file with the same content, when there is one that is not in the bin (CB-04).
     */
    public function sameContent(string $path): ?Media
    {
        $fingerprint = hash_file('sha256', $path);

        if ($fingerprint === false) {
            return null;
        }

        $id = DB::table('media')->where('custom_properties->'.self::FINGERPRINT, $fingerprint)->whereNull('trashed_at')->orderBy('id')->value('id');

        return is_numeric($id) ? Media::query()->find((int) $id) : null;
    }

    private function name(?string $typed, string $original): string
    {
        foreach ([trim((string) $typed), $original] as $candidate) {
            if ($candidate !== '' && ! $this->policy->isMeaninglessName($candidate)) {
                return $candidate;
            }
        }

        throw MediaException::meaninglessName();
    }

    /**
     * @throws MediaException when the real type is not a video type of the library, the file is larger than the limit or ffprobe cannot read it
     */
    private function assertAcceptableVideo(string $path, string $extension): void
    {
        $allowed = config()->array('uploads.library_video_extensions')[$extension] ?? [];

        if (! in_array((string) new \finfo(FILEINFO_MIME_TYPE)->file($path), (array) $allowed, true)) {
            throw MediaException::typeRefused();
        }

        if (filesize($path) > config()->integer('uploads.library_video_max_kilobytes') * 1024) {
            throw MediaException::videoTooLarge();
        }

        if ($this->video->available() && $this->video->probe($path) === null) {
            throw MediaException::videoUnreadable();
        }
    }

    private function assertAcceptable(string $path): void
    {
        if (! $this->policy->acceptsContents($path)) {
            throw MediaException::typeRefused();
        }

        if (! $this->policy->withinPixelLimit($path)) {
            throw MediaException::pixelsRefused();
        }
    }
}
