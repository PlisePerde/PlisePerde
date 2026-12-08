<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A cash-on-delivery order whose parcel the customer refused at the door (ODM-39); one row per order.
 *
 * @property int $id
 * @property int $order_id
 * @property Carbon $created_at
 * @property Carbon|null $stock_returned_at
 */
#[Fillable(['order_id', 'user_id', 'subject_key', 'recorded_by_user_id', 'note', 'stock_returned_at', 'stock_returned_by_user_id', 'created_at'])]
final class CashOnDeliveryRefusal extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'stock_returned_at' => 'datetime'];
    }
}
