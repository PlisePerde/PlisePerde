<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The orders whose cancellation request still waits for a decision: undecided, and the order can still be cancelled after
 * payment. The dashboard card and the order list filter read this one definition, so their numbers agree.
 */
final class PendingCancellations
{
    public static function orderIds(): Builder
    {
        return DB::table('order_cancellation_requests as requests')->join('orders as requested', 'requested.id', '=', 'requests.order_id')
            ->whereNull('requests.decision')->whereIn('requested.status', OrderStatus::paidCancellableValues())->select('requests.order_id');
    }
}
