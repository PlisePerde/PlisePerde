<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $zone_id
 * @property int $tax_class_id
 * @property string $tax_code
 * @property int $rate_numerator
 * @property int $rate_denominator
 * @property Carbon $valid_from
 * @property Carbon|null $valid_until
 * @property int|null $created_by_user_id
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['zone_id', 'tax_class_id', 'tax_code', 'rate_numerator', 'rate_denominator', 'valid_from', 'valid_until', 'created_by_user_id'])]
final class ZoneTaxRule extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'zone_tax_rules';

    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
        ];
    }
}
