<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\Media;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

/**
 * What the library records about a stored picture: its real width and height for the storefront (ICR-31, ICR-35) and who added it
 * (ICR-48). The picture itself was already re-encoded before it reached the disk (SanitizingFileAdder, SEC-51).
 */
final readonly class RecordUploadedImageDetails
{
    /** The signed-in person who added the file, shown in the library details (ICR-48). */
    public const string UPLOADER_PROPERTY = 'uploaded_by';

    private const string IMAGE_PREFIX = 'image/';

    public function handle(MediaHasBeenAddedEvent $event): void
    {
        $media = $event->media;

        if (! $media instanceof Media || ! str_starts_with((string) $media->mime_type, self::IMAGE_PREFIX)) {
            return;
        }

        $size = getimagesizefromstring((string) Storage::disk($media->disk)->get($media->getPathRelativeToRoot()));

        if ($size !== false) {
            $media->setCustomProperty('width', $size[0])->setCustomProperty('height', $size[1]);
        }

        $uploader = Auth::id();

        if (is_int($uploader)) {
            $media->setCustomProperty(self::UPLOADER_PROPERTY, $uploader);
        }

        $media->saveQuietly();
    }
}
