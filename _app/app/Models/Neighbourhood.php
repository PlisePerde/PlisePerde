<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An official neighbourhood of a district; deactivated, never deleted, so old addresses stay linked.
 *
 * @property int $district_id
 * @property string $official_code
 * @property string $name
 * @property string $name_folded
 * @property string|null $postal_code
 * @property bool $is_active
 */
#[Fillable(['district_id', 'official_code', 'name', 'name_folded', 'postal_code', 'is_active'])]
final class Neighbourhood extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
