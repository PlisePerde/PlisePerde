<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * The text of a campaign area in one language.
 *
 * @property int $id
 * @property int $banner_id
 * @property string $locale
 * @property string|null $eyebrow
 * @property string $title
 * @property string|null $body
 * @property string|null $primary_label
 * @property string|null $primary_url
 * @property string|null $secondary_label
 * @property string|null $secondary_url
 * @property string|null $image_alt
 * @property bool $is_ready
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['banner_id', 'locale', 'eyebrow', 'title', 'body', 'primary_label', 'primary_url', 'secondary_label', 'secondary_url', 'image_alt', 'is_ready'])]
final class BannerTranslation extends Model
{
    protected function casts(): array
    {
        return ['is_ready' => 'boolean'];
    }
}
