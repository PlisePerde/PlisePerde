<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $item_id
 * @property string $locale
 * @property string $label
 * @property string|null $help_text
 */
#[Fillable(['item_id', 'locale', 'label', 'help_text'])]
final class InstallationChecklistItemTranslation extends Model
{
    #[\Override]
    public $timestamps = false;
}
