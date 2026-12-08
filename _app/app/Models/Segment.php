<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A group of customers described by rules. Segments are switched off, never deleted: campaigns may refer to them.
 *
 * @property int $id
 * @property string $public_id
 * @property string $code_key
 * @property string $name
 * @property string $match_mode
 * @property bool $is_active
 * @property Carbon|null $last_computed_at
 */
#[Fillable(['code_key', 'name', 'match_mode', 'is_active', 'last_computed_at'])]
final class Segment extends Model
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'customers';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_computed_at' => 'datetime'];
    }

    /**
     * @return HasMany<SegmentRule, $this>
     */
    public function rules(): HasMany
    {
        return $this->hasMany(SegmentRule::class);
    }
}
