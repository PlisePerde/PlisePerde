<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;

/**
 * The library pictures a panel field may choose from (SEO social picture, image-and-text blocks): images that are neither binned
 * nor archived, found by name or file name.
 */
final class MediaPicker
{
    private const int LIMIT = 50;

    /**
     * @return array<int, string> media id => label
     */
    public function search(string $search): array
    {
        $term = '%'.addcslashes($search, '%_\\').'%';

        return Media::query()->pickable()->where('mime_type', 'like', 'image/%')
            ->where(static fn ($query) => $query->where('name', 'like', $term)->orWhere('file_name', 'like', $term))
            ->orderBy('name')->limit(self::LIMIT)->get()
            ->mapWithKeys(fn (Media $media): array => [$media->id => $this->describe($media)])->all();
    }

    public function label(mixed $value): ?string
    {
        $media = is_numeric($value) ? Media::query()->find((int) $value) : null;

        return $media instanceof Media ? $this->describe($media) : null;
    }

    /**
     * Whether a value may be saved: an image of the library that is not in the bin (an archived one already chosen stays valid).
     */
    public function accepts(int $id): bool
    {
        return Media::query()->whereKey($id)->notTrashed()->where('mime_type', 'like', 'image/%')->exists();
    }

    private function describe(Media $media): string
    {
        return $media->name.' ('.$media->file_name.')';
    }
}
