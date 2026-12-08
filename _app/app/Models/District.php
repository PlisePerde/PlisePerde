<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reference data; rows are deactivated, never deleted.
 *
 * @property int $id
 * @property int $province_id
 * @property string $official_code
 * @property string $name
 * @property string $name_folded
 * @property bool $is_active
 */
#[Fillable(['province_id', 'official_code', 'name', 'name_folded', 'is_active'])]
final class District extends Model
{
    #[\Override]
    protected $table = 'districts';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<Province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /**
     * @return Collection<int, self> the active districts of a province, by name
     */
    public static function activeOf(int $provinceId): Collection
    {
        return self::query()->where('province_id', $provinceId)->where('is_active', true)->orderBy('name_folded')->get();
    }
}
