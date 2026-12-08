<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Services\Security\ImageReencoder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Evidence photos of a return stay on the private disk, outside the public folder, and are re-encoded so EXIF position
 * data and embedded payloads are gone (IAD-17). Folder: {folder}/{public_id}/ (returns by default; service requests reuse it).
 */
final readonly class ReturnPhotos
{
    public function __construct(private ImageReencoder $images) {}

    /**
     * @param  list<string>  $temporaryPaths  paths on the private disk written by the upload field
     * @return list<string> final paths
     */
    public function store(string $publicId, array $temporaryPaths, string $folder = 'returns'): array
    {
        $disk = Storage::disk('local');
        $stored = [];

        foreach ($temporaryPaths as $path) {
            // Only what the upload field wrote into this folder's temporary directory is touched: a path sent by a browser must never reach another file.
            if (! str_starts_with($path, $folder.'/tmp/') || str_contains($path, '..')) {
                continue;
            }

            try {
                $clean = $this->images->toWebp($disk->get($path) ?? '');
            } catch (InvalidArgumentException) {
                $disk->delete($path);

                continue;
            }

            $final = $folder.'/'.$publicId.'/'.Str::uuid().'.webp';
            $disk->put($final, $clean);
            $disk->delete($path);
            $stored[] = $final;
        }

        return $stored;
    }
}
