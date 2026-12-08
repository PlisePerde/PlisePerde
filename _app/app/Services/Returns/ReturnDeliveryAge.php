<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Full days since an order was delivered, read from its status history; null while no delivery is on record.
 */
final class ReturnDeliveryAge
{
    public function label(int $orderId): ?string
    {
        $delivered = DB::table('order_status_history')->where('order_id', $orderId)->where('to_status', OrderStatus::Delivered->value)->min('occurred_at');

        return is_string($delivered) ? (string) __('order_ops.cod.days', ['days' => (int) CarbonImmutable::parse($delivered, 'UTC')->diffInDays(now())]) : null;
    }
}
