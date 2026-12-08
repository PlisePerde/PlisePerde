<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use App\Models\MediaTag;
use Illuminate\Support\Facades\DB;

/**
 * Adds and removes library tags on many files at once (ICR-44). A name is stored once, trimmed; adding it again changes nothing.
 */
final class MediaTags
{
    /**
     * @param  iterable<Media>  $files
     * @param  array<int, string>  $names
     * @return list<int> ids of the tags
     */
    public function attach(iterable $files, array $names): array
    {
        return DB::transaction(function () use ($files, $names): array {
            $ids = [];

            foreach ($this->clean($names) as $name) {
                $ids[] = MediaTag::query()->firstOrCreate(['name' => $name])->id;
            }

            foreach ($files as $media) {
                $media->tags()->syncWithoutDetaching($ids);
            }

            return $ids;
        });
    }

    /**
     * @param  iterable<Media>  $files
     * @param  array<int, int>  $tagIds
     */
    public function detach(iterable $files, array $tagIds): void
    {
        foreach ($files as $media) {
            $media->tags()->detach($tagIds);
        }
    }

    /**
     * @return array<int, string> tag id => name
     */
    public function options(): array
    {
        return MediaTag::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * @param  array<int, string>  $names
     * @return list<string>
     */
    private function clean(array $names): array
    {
        $clean = [];

        foreach ($names as $name) {
            $name = mb_substr(trim($name), 0, MediaTag::MAX_LENGTH);

            if ($name !== '') {
                $clean[] = $name;
            }
        }

        return array_values(array_unique($clean));
    }
}
