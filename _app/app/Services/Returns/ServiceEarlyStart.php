<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ProductType;
use Illuminate\Support\Facades\DB;

/**
 * The buyer's express request that a service starts before the withdrawal period ends (LEG-03-0095) and what the seller may keep
 * of a withdrawn service because of it (LEG-03-0154, ADR-0367). Without the request the buyer owes nothing for a performed
 * service; with it the performed service line stays with the seller in full, a service not performed is always refunded.
 */
final readonly class ServiceEarlyStart
{
    public function __construct(private ReturnServiceLines $lines) {}

    public function consented(int $orderId): bool
    {
        return DB::table('orders')->where('id', $orderId)->whereNotNull('service_early_start_accepted_at')->exists();
    }

    /** The money of the service line the seller keeps after a withdrawal, in minor units of the order currency. */
    public function retainedMinor(int $orderId, int $orderItemId): int
    {
        if (! $this->consented($orderId) || ! $this->lines->wasPerformed($orderId)) {
            return 0;
        }

        return (int) DB::table('order_items')->where('order_id', $orderId)->where('id', $orderItemId)->where('item_kind', ProductType::Service->value)->value('total_minor');
    }
}
