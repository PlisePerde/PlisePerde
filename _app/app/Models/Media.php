<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * Library file with the project columns: language, virtual folder and a recycle-bin timestamp (content-media.md).
 *
 * @property string|null $locale
 * @property int|null $folder_id
 * @property string|null $alt_text_source
 * @property Carbon|null $trashed_at
 * @property Carbon|null $archived_at
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['model_type', 'model_id', 'uuid', 'collection_name', 'name', 'file_name', 'mime_type', 'disk', 'conversions_disk', 'size', 'manipulations', 'custom_properties', 'generated_conversions', 'responsive_images', 'order_column', 'locale', 'folder_id', 'alt_text_source', 'trashed_at', 'archived_at'])]
final class Media extends BaseMedia
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [...parent::casts(), 'trashed_at' => 'datetime', 'archived_at' => 'datetime'];
    }

    /**
     * @return BelongsToMany<MediaTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(MediaTag::class, 'media_tag_assignments', 'media_id', 'media_tag_id');
    }

    /**
     * The alt text or title a person wrote for one language (`custom_properties.{property}.{locale}`, ICR-47). Another
     * language's text is never borrowed (content-media.md, edge case "alt missing in one language").
     */
    public function localizedText(string $property, string $locale): ?string
    {
        $text = $this->getCustomProperty($property.'.'.$locale);

        return is_string($text) && trim($text) !== '' ? trim($text) : null;
    }

    /**
     * A video of the library (spec 110): its cover, length and size are kept in the custom properties when it was uploaded.
     */
    public function isVideo(): bool
    {
        return str_starts_with((string) $this->mime_type, 'video/');
    }

    public function videoPosterId(): ?int
    {
        $id = $this->getCustomProperty('poster_media_id');

        return is_int($id) ? $id : null;
    }

    public function videoSeconds(): ?int
    {
        $seconds = $this->getCustomProperty('duration_seconds');

        return is_int($seconds) && $seconds > 0 ? $seconds : null;
    }

    /**
     * @param  Builder<Media>  $query
     * @return Builder<Media>
     */
    public function scopeNotTrashed(Builder $query): Builder
    {
        return $query->whereNull('trashed_at');
    }

    /**
     * Files offered when a record chooses a library picture: neither binned nor archived.
     *
     * @param  Builder<Media>  $query
     * @return Builder<Media>
     */
    public function scopePickable(Builder $query): Builder
    {
        return $query->whereNull('trashed_at')->whereNull('archived_at');
    }

    /**
     * A file that is not in the bin, by its folder uuid.
     */
    public static function liveByUuid(string $uuid): ?self
    {
        return self::query()->notTrashed()->where('uuid', $uuid)->first();
    }
}
