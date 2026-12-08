<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\HasTranslations;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * A campaign area of the storefront (docs/04-database/schema/content.md §1): placement, schedule, order and per-language texts.
 *
 * @property int $id
 * @property string $public_id
 * @property string $placement_key
 * @property bool $is_active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property int $sort_order
 * @property string|null $video_path
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['placement_key', 'is_active', 'starts_at', 'ends_at', 'sort_order', 'video_path'])]
final class Banner extends Model implements HasMedia
{
    use HasPublicId;
    use HasStandardMedia;

    /** @use HasTranslations<BannerTranslation> */
    use HasTranslations;

    public const string HOME_CAMPAIGN = 'home_campaign';

    public const string SHARED_IMAGE = 'image';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    protected function translationModel(): string
    {
        return BannerTranslation::class;
    }

    /**
     * The media collection holding the image of one language; the shared image is the "image" collection.
     */
    public static function collectionFor(string $locale): string
    {
        return self::SHARED_IMAGE.'_'.$locale;
    }
}
