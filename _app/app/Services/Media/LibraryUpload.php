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

    public function __construct(private SeoFileName $names, private ImageUploadPolicy $policy, private AuditLogger $audit) {}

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

        if ($extension !== '' && ! array_key_exists($extension, config()->array('uploads.extensions'))) {
            throw new InvalidArgumentException('The file type ".'.$extension.'" is not allowed in the media library.');
        }

        $name = $this->name($baseName, pathinfo($original, PATHINFO_FILENAME));
        $this->assertAcceptable($file instanceof UploadedFile ? $file->getRealPath() : $file);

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

        return $media;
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
