<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $colour_series_id
 * @property string $locale
 * @property string $name
 * @property string|null $description
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['colour_series_id', 'locale', 'name', 'description'])]
final class ColourSeriesTranslation extends Model
{
    #[\Override]
    protected $table = 'colour_series_translations';

    #[\Override]
    public $timestamps = false;
}
