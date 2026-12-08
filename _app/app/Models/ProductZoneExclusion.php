<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A product that is not sold in a zone (BLG-10).
 *
 * @property int $id
 * @property int $product_id
 * @property int $zone_id
 */
#[Fillable(['product_id', 'zone_id'])]
final class ProductZoneExclusion extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    public const null UPDATED_AT = null;
}
