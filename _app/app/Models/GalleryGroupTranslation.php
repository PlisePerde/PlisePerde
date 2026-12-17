<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * The name of a gallery group in one language (spec 095).
 *
 * @property int $id
 * @property int $gallery_group_id
 * @property string $locale
 * @property string $name
 */
#[Fillable(['gallery_group_id', 'locale', 'name'])]
#[ObservedBy(PageCacheObserver::class)]
final class GalleryGroupTranslation extends Model
{
    #[\Override]
    protected $table = 'gallery_group_translations';
}
