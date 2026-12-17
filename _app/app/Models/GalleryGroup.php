<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\HasTranslations;
use App\Models\Contracts\Translatable;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;

/**
 * A picture group of the gallery page (spec 095): a name per language, a place in the page's order, a visibility switch and the
 * pictures, which sit in the readable folder `gallery/` and are filed in the media screen's "Galeri" folder.
 *
 * @property int $id
 * @property int $page_id
 * @property int $sort_order
 * @property bool $is_visible
 */
#[Fillable(['page_id', 'sort_order', 'is_visible'])]
#[ObservedBy(PageCacheObserver::class)]
final class GalleryGroup extends Model implements HasMedia, Translatable
{
    use HasStandardMedia;

    /** @use HasTranslations<GalleryGroupTranslation> */
    use HasTranslations;

    public const string PICTURES_COLLECTION = 'pictures';

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PICTURES_COLLECTION);
    }

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_visible' => 'boolean'];
    }

    protected function translationModel(): string
    {
        return GalleryGroupTranslation::class;
    }
}
