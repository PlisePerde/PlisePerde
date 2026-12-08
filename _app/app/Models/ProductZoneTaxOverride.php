<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $product_id
 * @property int $zone_id
 * @property string $tax_mode
 * @property int|null $rate_numerator
 * @property int|null $rate_denominator
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['product_id', 'zone_id', 'tax_mode', 'rate_numerator', 'rate_denominator'])]
final class ProductZoneTaxOverride extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'product_zone_tax_overrides';
}
