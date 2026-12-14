<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasPanelSlugs;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\HasTranslations;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * A blog post (docs/04-database/schema/content.md): status, dates, author and the per-language texts.
 *
 * @property int $id
 * @property string $public_id
 * @property PublicationStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $publish_at
 * @property Carbon|null $content_updated_at
 * @property int|null $author_user_id
 * @property bool $is_cornerstone
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['status', 'published_at', 'publish_at', 'content_updated_at', 'author_user_id', 'is_cornerstone'])]
final class Post extends Model implements HasMedia
{
    use HasStandardMedia;

    public const string COVER_COLLECTION = 'cover';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER_COLLECTION)->singleFile();
    }

    use HasPanelSlugs;
    use HasPublicId;

    /** @use HasTranslations<PostTranslation> */
    use HasTranslations;

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'publish_at' => 'datetime', 'content_updated_at' => 'datetime', 'is_cornerstone' => 'boolean', 'status' => PublicationStatus::class];
    }

    protected function translationModel(): string
    {
        return PostTranslation::class;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    /**
     * The blog categories the post belongs to; `is_primary` marks the one the breadcrumb, the card label and the related reading follow.
     *
     * @return BelongsToMany<BlogCategory, $this, Pivot, 'pivot'>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(BlogCategory::class, 'blog_category_post')->withPivot('is_primary');
    }
}
