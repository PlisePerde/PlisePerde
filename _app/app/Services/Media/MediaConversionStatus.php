<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use Spatie\MediaLibrary\Conversions\FileManipulator;

/**
 * Whether the queued conversions of a picture are finished, and a way to run them again after a failure (content-media.md,
 * edge case "conversion failed"). The storefront shows finished conversions only.
 */
final readonly class MediaConversionStatus
{
    public function __construct(private FileManipulator $manipulator, private ReadableFolders $folders) {}

    /**
     * @return array{done: int, expected: int}
     */
    public function of(Media $media): array
    {
        $names = array_keys($this->folders->conversions($media->model_type, $media->collection_name));
        $done = count(array_filter($names, static fn (string|int $name): bool => $media->hasGeneratedConversion((string) $name)));

        return ['done' => $done, 'expected' => str_starts_with((string) $media->mime_type, 'image/') ? count($names) : 0];
    }

    public function retry(Media $media): void
    {
        $this->manipulator->createDerivedFiles($media);
    }
}
