<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One dealer discount: everything, one category or one product, in basis points (1000 = 10 %).
 *
 * @property int $id
 * @property int $customer_group_id
 * @property string $scope
 * @property int|null $category_id
 * @property int|null $product_id
 * @property int $discount_bp
 * @property string $scope_key
 * @property Carbon|null $valid_from
 * @property Carbon|null $valid_until
 */
#[Fillable(['customer_group_id', 'scope', 'category_id', 'product_id', 'discount_bp', 'scope_key', 'valid_from', 'valid_until'])]
final class CustomerGroupDiscount extends Model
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
