<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One group price list row: the base price of a product (or one variant) for a customer group, either a strategy price in
 * kuruş or the matrix the group uses (B2B-06).
 *
 * @property int $id
 * @property int $customer_group_id
 * @property int $product_id
 * @property int|null $product_variant_id
 * @property int|null $price_minor
 * @property int|null $price_matrix_id
 * @property string $scope_key
 * @property Carbon|null $valid_from
 * @property Carbon|null $valid_until
 */
#[Fillable(['customer_group_id', 'product_id', 'product_variant_id', 'price_minor', 'price_matrix_id', 'scope_key', 'valid_from', 'valid_until'])]
final class CustomerGroupPrice extends Model
{
    protected function casts(): array
    {
        return ['valid_from' => 'datetime', 'valid_until' => 'datetime'];
    }

    /**
     * @return BelongsTo<CustomerGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }
}
