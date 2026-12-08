<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The one row that remembers whether the Google Business Profile still carries older business details (AI-26).
 *
 * @property int $id
 * @property string $fingerprint
 * @property string|null $confirmed_fingerprint
 * @property Carbon $changed_at
 * @property Carbon|null $confirmed_at
 * @property int|null $confirmed_by_user_id
 */
#[Fillable(['fingerprint', 'confirmed_fingerprint', 'changed_at', 'confirmed_at', 'confirmed_by_user_id'])]
final class BusinessProfileSync extends Model
{
    protected function casts(): array
    {
        return ['changed_at' => 'datetime', 'confirmed_at' => 'datetime'];
    }
}
