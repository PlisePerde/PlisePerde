<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $option_id
 * @property string $locale
 * @property string $name
 * @property string|null $description
 * @property string|null $lot_note
 * @property string|null $composition
 * @property string|null $care_text
 * @property string|null $measuring_text
 * @property string|null $clearance_label
 * @property string|null $tooltip
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['option_id', 'locale', 'name', 'description', 'lot_note', 'composition', 'care_text', 'measuring_text', 'clearance_label', 'tooltip'])]
final class OptionTranslation extends Model
{
    #[\Override]
    protected $table = 'option_translations';

    #[\Override]
    public $timestamps = false;
}
