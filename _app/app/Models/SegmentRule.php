<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One condition of a segment: a metric of the customer compared with a number (docs/06-panels/blueprints/admin-segment.md).
 *
 * @property int $id
 * @property int $segment_id
 * @property string $metric
 * @property string $operator
 * @property int $value_integer
 * @property string|null $currency_code
 * @property int|null $window_days
 */
#[Fillable(['segment_id', 'metric', 'operator', 'value_integer', 'currency_code', 'window_days'])]
final class SegmentRule extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = Segment::AUDIT_LOG;

    #[\Override]
    public $timestamps = false;
}
