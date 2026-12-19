<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * The library pictures a panel field may choose from (SEO social picture, image-and-text blocks): images that are neither binned
 * nor archived, found by name or file name.
 */
final class MediaPicker
{
    private const int LIMIT = 50;

    /**
     * The newest pictures of the library for a gallery grid, found by name or file name; the files of one record are left out (they are
     * already on it).
     *
     * @return Collection<int, Media>
     */
    public function images(string $search, ?Model $except = null, int $limit = 60): Collection
    {
        $term = '%'.addcslashes($search, '%_\\').'%';

        return Media::query()->pickable()->where('mime_type', 'like', 'image/%')
            ->when($except?->exists === true, static fn ($query) => $query->where(static fn ($inner) => $inner->where('model_type', '!=', $except?->getMorphClass())->orWhere('model_id', '!=', $except?->getKey())))
            ->where(static fn ($query) => $query->where('name', 'like', $term)->orWhere('file_name', 'like', $term))
            ->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * The videos of the library a video record may choose from (spec 110), found by name or file name.
     *
     * @return array<int, string> media id => label with the length
     */
    public function searchVideos(string $search): array
    {
        $term = '%'.addcslashes($search, '%_\\').'%';

        return Media::query()->pickable()->where('mime_type', 'like', 'video/%')
            ->where(static fn ($query) => $query->where('name', 'like', $term)->orWhere('file_name', 'like', $term))
            ->orderByDesc('id')->limit(self::LIMIT)->get()
            ->mapWithKeys(fn (Media $media): array => [$media->id => $this->describeVideo($media)])->all();
    }

    public function videoLabel(mixed $value): ?string
    {
        $media = is_numeric($value) ? Media::query()->find((int) $value) : null;

        return $media instanceof Media && $media->isVideo() ? $this->describeVideo($media) : null;
    }

    public function acceptsVideo(int $id): bool
    {
        return Media::query()->whereKey($id)->notTrashed()->where('mime_type', 'like', 'video/%')->exists();
    }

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

    private function describeVideo(Media $media): string
    {
        $seconds = $media->videoSeconds();

        return $this->describe($media).($seconds === null ? '' : ' · '.intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT));
    }

    private function describe(Media $media): string
    {
        return $media->name.' ('.$media->file_name.')';
    }
}
