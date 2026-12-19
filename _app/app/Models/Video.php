<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\VideoSourceKind;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasTranslations;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A video of the video page (spec 110): a library file or a link, its cover, length and order; the texts are per language.
 *
 * @property int $id
 * @property string $public_id
 * @property VideoSourceKind $source
 * @property int|null $media_id
 * @property string|null $source_url
 * @property string|null $external_id
 * @property string|null $external_hash
 * @property int|null $poster_media_id
 * @property int|null $duration_seconds
 * @property PublicationStatus $status
 * @property Carbon|null $published_at
 * @property bool $is_featured
 * @property int $sort_order
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['source', 'media_id', 'source_url', 'external_id', 'external_hash', 'poster_media_id', 'duration_seconds', 'status', 'published_at', 'is_featured', 'sort_order'])]
final class Video extends Model
{
    use HasPublicId;

    /** @use HasTranslations<VideoTranslation> */
    use HasTranslations;

    protected function casts(): array
    {
        return ['source' => VideoSourceKind::class, 'status' => PublicationStatus::class, 'published_at' => 'datetime', 'is_featured' => 'boolean'];
    }

    protected function translationModel(): string
    {
        return VideoTranslation::class;
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function poster(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'poster_media_id');
    }

    /**
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublicationStatus::Published->value)->where('published_at', '<=', now());
    }
}
