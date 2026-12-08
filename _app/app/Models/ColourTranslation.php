<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $colour_id
 * @property string $locale
 * @property string $name
 */
#[ObservedBy([ListingCacheObserver::class, PageCacheObserver::class])]
#[Fillable(['colour_id', 'locale', 'name'])]
final class ColourTranslation extends Model
{
    #[\Override]
    protected $table = 'colour_translations';

    #[\Override]
    public $timestamps = false;
}
