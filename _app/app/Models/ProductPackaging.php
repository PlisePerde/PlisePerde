<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Package cross-section and weight formula of a made-to-measure product (KRG-07, SKR-05).
 *
 * @property int $id
 * @property int $product_id
 * @property int $section_width_mm
 * @property int $section_height_mm
 * @property int $base_weight_g
 * @property int $weight_per_m2_g
 */
#[Fillable(['product_id', 'section_width_mm', 'section_height_mm', 'base_weight_g', 'weight_per_m2_g'])]
final class ProductPackaging extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'product_packaging';

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
