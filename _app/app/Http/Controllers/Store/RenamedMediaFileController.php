<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\Media;
use App\Services\Media\MediaRenamer;
use App\Services\Media\ReadableFolders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Files are served straight from disk; this runs only when an address inside a readable folder misses. The earlier name of a
 * renamed file (`MediaRenamer::PREVIOUS_NAMES`), or of one of its versions, answers 301 to the current file (ICR-45); anything
 * else is 404.
 */
final readonly class RenamedMediaFileController
{
    public function __construct(private ReadableFolders $folders) {}

    public function __invoke(string $folder, string $path): RedirectResponse
    {
        [$base, $conversion] = $this->split(basename($path));
        $media = $this->renamedFrom($folder, $base);

        if ($media === null && $conversion !== null) {
            // "old-name-small.webp" may also be an original whose own name ends like a version.
            [$base, $conversion] = [pathinfo(basename($path), PATHINFO_FILENAME), null];
            $media = $this->renamedFrom($folder, $base);
        }

        abort_unless($media instanceof Media, 404);

        $version = $conversion !== null && $media->hasGeneratedConversion($conversion) ? $conversion : '';

        abort_unless(Storage::disk($media->disk)->exists($media->getPathRelativeToRoot($version)), 404);

        return new RedirectResponse($media->getUrl($version), 301);
    }

    /**
     * "old-name-medium.webp" → ["old-name", "medium"]; ["old-name", null] for a name without a version suffix.
     *
     * @return array{string, string|null}
     */
    private function split(string $fileName): array
    {
        $base = pathinfo($fileName, PATHINFO_FILENAME);

        foreach (array_keys(config()->array('uploads.conversions')) as $name) {
            if (str_ends_with($base, '-'.$name)) {
                return [substr($base, 0, -strlen('-'.$name)), (string) $name];
            }
        }

        return [$base, null];
    }

    private function renamedFrom(string $folder, string $base): ?Media
    {
        return Media::query()
            ->whereJsonContains('custom_properties->'.MediaRenamer::PREVIOUS_NAMES, $base)
            ->get()
            ->first(fn (Media $media): bool => $this->folders->folderOf($media->model_type, $media->collection_name) === $folder);
    }
}
