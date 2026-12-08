<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use App\Services\Production\ReplanMarker;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A public holiday or closure that stops production, shipping or installation (URT-23).
 *
 * @property int $id
 * @property string $public_id
 * @property Carbon $holiday_date
 * @property string $name
 * @property string $kind
 * @property bool $is_half_day
 * @property bool $affects_production
 * @property bool $affects_shipping
 * @property bool $affects_installation
 */
#[Fillable(['holiday_date', 'name', 'kind', 'is_half_day', 'affects_production', 'affects_shipping', 'affects_installation'])]
final class Holiday extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    use HasPublicId;

    #[\Override]
    protected $table = 'holidays';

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
        self::saved($mark);
        self::deleted($mark);
    }

    protected function casts(): array
    {
        return ['holiday_date' => 'date:Y-m-d', 'is_half_day' => 'boolean', 'affects_production' => 'boolean', 'affects_shipping' => 'boolean', 'affects_installation' => 'boolean'];
    }
}
