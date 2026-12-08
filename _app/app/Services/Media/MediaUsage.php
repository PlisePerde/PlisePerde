<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use App\Models\MediaLibraryItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Where a media file is used (ICR-46). A file attached to a record counts once through that record; a library file counts
 * through the references other records registered in `media_usages`. The count is what the delete guard and the
 * "used in 3 products" warning read, so both always agree.
 */
final class MediaUsage
{
    private const string REGISTERED_COLUMN = 'registered_usages';

    /**
     * @return list<array{type: string, id: int, field: string}> type is the short class name of the using record
     */
    public function uses(Media $media): array
    {
        $uses = [];

        if ($media->model_type !== MediaLibraryItem::class) {
            $uses[] = ['type' => class_basename((string) $media->model_type), 'id' => (int) $media->model_id, 'field' => (string) $media->collection_name];
        }

        foreach (DB::table('media_usages')->where('media_id', $media->id)->orderBy('id')->get() as $row) {
            $uses[] = ['type' => class_basename((string) $row->usable_type), 'id' => (int) $row->usable_id, 'field' => (string) $row->field];
        }

        return $uses;
    }

    public function count(Media $media): int
    {
        $registered = $media->getAttributeValue(self::REGISTERED_COLUMN);

        if (! is_int($registered) && ! is_numeric($registered)) {
            return count($this->uses($media));
        }

        return (int) $registered + ($media->model_type === MediaLibraryItem::class ? 0 : 1);
    }

    /**
     * Adds the number of registered references to every row of a media query in one subselect, so a list shows the counts without a
     * query per row; count() reads it when present and falls back to the full lookup otherwise.
     *
     * @param  Builder<Media>  $query
     * @return Builder<Media>
     */
    public function withRegisteredCount(Builder $query): Builder
    {
        return $query->addSelect([
            self::REGISTERED_COLUMN => DB::table('media_usages')->selectRaw('count(*)')->whereColumn('media_usages.media_id', 'media.id'),
        ]);
    }

    /**
     * Makes the references of one record field exactly the given files; call it from the code that saves the record.
     *
     * @param  list<int>  $mediaIds
     */
    public function sync(Model $usable, string $field, array $mediaIds): void
    {
        $type = $usable::class;
        $mediaIds = array_values(array_unique($mediaIds));

        DB::transaction(function () use ($usable, $type, $field, $mediaIds): void {
            DB::table('media_usages')->where('usable_type', $type)->where('usable_id', $usable->getKey())->where('field', $field)->whereNotIn('media_id', $mediaIds)->delete();

            foreach ($mediaIds as $mediaId) {
                DB::table('media_usages')->insertOrIgnore(['media_id' => $mediaId, 'usable_type' => $type, 'usable_id' => $usable->getKey(), 'field' => $field, 'created_at' => now()]);
            }
        });
    }
}
