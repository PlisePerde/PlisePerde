<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The sentence under the name of a catalogue series in one language (spec 112).
 *
 * @property int $id
 * @property int $catalog_series_id
 * @property string $locale
 * @property string $line
 */
#[Fillable(['catalog_series_id', 'locale', 'line'])]
final class CatalogSeriesTranslation extends Model {}
