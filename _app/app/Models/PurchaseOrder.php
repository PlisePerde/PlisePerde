<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property string $po_number
 * @property int $supplier_id
 * @property string $status
 * @property string $currency_code
 * @property int $currency_exponent
 * @property int $total_minor
 */
#[Fillable(['po_number', 'supplier_id', 'status', 'currency_code', 'currency_exponent', 'subtotal_minor', 'tax_minor', 'total_minor', 'ordered_at', 'expected_date', 'created_by_user_id', 'version'])]
final class PurchaseOrder extends Model
{
    use HasPublicId;

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->chaperone('purchaseOrder');
    }
}
