<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $option_group_id
 * @property string $locale
 * @property string $name
 * @property string|null $help_text
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['option_group_id', 'locale', 'name', 'help_text'])]
final class OptionGroupTranslation extends Model
{
    #[\Override]
    protected $table = 'option_group_translations';

    #[\Override]
    public $timestamps = false;
}
