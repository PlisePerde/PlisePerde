<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Observers\PriceVersionObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $product_id
 * @property int $option_id
 * @property int|null $min_width_mm
 * @property int|null $max_width_mm
 * @property int|null $min_height_mm
 * @property int|null $max_height_mm
 * @property int|null $max_area_mm2
 */
#[ObservedBy(PriceVersionObserver::class)]
#[Fillable(['product_id', 'option_id', 'min_width_mm', 'max_width_mm', 'min_height_mm', 'max_height_mm', 'max_area_mm2'])]
final class ProductDimensionLimit extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'product_dimension_limits';

    #[\Override]
    public $timestamps = false;
}
