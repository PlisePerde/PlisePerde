<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\ReturnStatus;
use Illuminate\Database\Query\Builder;

/**
 * C-009: a line the shop has taken back and paid back in full is no longer a purchase to rate, so it is neither offered for a review
 * nor invited to one. A part refund keeps the line open, because the member still owns the rest.
 */
final class RefundedLines
{
    /**
     * Keeps only the `order_items` rows of `$query` (the table must be aliased `i`) that are not returned and refunded in their whole quantity.
     */
    public static function except(Builder $query): Builder
    {
        return $query->whereRaw(
            'COALESCE((SELECT SUM(ri.quantity) FROM return_items AS ri INNER JOIN returns AS r ON r.id = ri.return_id WHERE ri.order_item_id = i.id AND r.status = ?), 0) < i.quantity',
            [ReturnStatus::Refunded->value],
        );
    }
}
