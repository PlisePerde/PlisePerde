<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Files are served straight from disk; this runs only when an old uuid address misses. Every file left its uuid folder for a
 * readable one (ADR-0812, `MediaFolderMover`), so the old address of a file or of one of its conversions answers 301 to where the
 * file sits now (ICR-37); anything else is 404.
 */
final class MovedMediaFileController
{
    public function __invoke(string $uuid, string $path): RedirectResponse
    {
        $media = Media::liveByUuid($uuid);

        abort_unless($media instanceof Media, 404);

        $conversion = $this->conversionOf($path);
        $current = $conversion === null || ! $media->hasGeneratedConversion($conversion) ? $media->getPathRelativeToRoot() : $media->getPathRelativeToRoot($conversion);

        // The requested file is the current one but missing on disk: redirecting to itself would loop.
        abort_if($current === $uuid.'/'.$path || ! Storage::disk($media->disk)->exists($current), 404);

        return new RedirectResponse($conversion !== null && $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl(), 301);
    }

    /**
     * "conversions/old-name-medium.webp" → "medium"; null for the original file.
     */
    private function conversionOf(string $path): ?string
    {
        if (! str_starts_with($path, 'conversions/')) {
            return null;
        }

        foreach (array_keys(config()->array('uploads.conversions')) as $name) {
            if (str_ends_with($path, '-'.$name.'.webp')) {
                return (string) $name;
            }
        }

        return null;
    }
}
