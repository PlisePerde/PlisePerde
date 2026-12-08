<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use App\Rules\CapacityPeriodIsFree;
use App\Services\Production\ReplanMarker;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * One weekday of the weekly production capacity template, valid from a date (URT-23, URT-24).
 *
 * @property int $id
 * @property string $public_id
 * @property string $capacity_key
 * @property int $weekday
 * @property int $max_units
 * @property int $max_area_mm2
 * @property Carbon $valid_from
 * @property Carbon|null $valid_until
 */
#[Fillable(['capacity_key', 'weekday', 'max_units', 'max_area_mm2', 'valid_from', 'valid_until'])]
final class ProductionCapacity extends Model
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'production_capacities';

    #[\Override]
    public $timestamps = false;

    /**
     * A calendar change never moves a plan; jobs it no longer holds are marked for replanning (URT-27).
     */
    protected static function booted(): void
    {
        $mark = static function (): void {
            app(ReplanMarker::class)->mark();
        };
        self::saving(static function (self $capacity): void {
            if (CapacityPeriodIsFree::overlaps($capacity->capacity_key, $capacity->weekday, $capacity->valid_from->toDateString(), $capacity->valid_until?->toDateString(), $capacity->exists ? $capacity->id : null)) {
                throw ValidationException::withMessages(['weekday' => (string) __('admin.calendar.period_overlaps')]);
            }
        });
        self::saved($mark);
        self::deleted($mark);
    }

    protected function casts(): array
    {
        return ['valid_from' => 'date:Y-m-d', 'valid_until' => 'date:Y-m-d'];
    }
}
