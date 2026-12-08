<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The share of an order's shipping discount one promotion paid; the sum stays on `orders.shipping_discount_minor`.
 *
 * @property int $order_id
 * @property int $promotion_id
 * @property int $amount_minor
 */
#[Fillable(['order_id', 'promotion_id', 'amount_minor'])]
final class OrderShippingDiscount extends Model
{
    #[\Override]
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Promotion, $this>
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }
}
