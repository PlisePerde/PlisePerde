<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * When the indexed content of one address in one language last really changed (SR-07).
 *
 * @property int $id
 * @property string $target_type
 * @property string $target_key
 * @property string $locale
 * @property string $fingerprint
 * @property Carbon $modified_at
 */
#[Fillable(['target_type', 'target_key', 'locale', 'fingerprint', 'modified_at'])]
final class ContentFreshness extends Model
{
    #[\Override]
    protected $table = 'content_freshness';

    protected function casts(): array
    {
        return ['modified_at' => 'datetime'];
    }
}
