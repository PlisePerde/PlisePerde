<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\ReturnStatus;
use App\Enums\ServiceRequestStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A return or service request that still waits for somebody keeps a delivered order open (SPR-16).
 */
final class OpenReturnCases
{
    public function exist(int $orderId): bool
    {
        return $this->returns()->where('order_id', $orderId)->exists() || $this->serviceRequests()->where('order_id', $orderId)->exists();
    }

    /**
     * Narrows a query to orders without an open case.
     *
     * @param  Builder  $orders  a query whose orders table is aliased as $alias
     */
    public function excludeFrom(Builder $orders, string $alias): Builder
    {
        return $orders
            ->whereNotExists($this->returns()->selectRaw('1')->whereColumn('returns.order_id', $alias.'.id'))
            ->whereNotExists($this->serviceRequests()->selectRaw('1')->whereColumn('service_requests.order_id', $alias.'.id'));
    }

    private function returns(): Builder
    {
        return DB::table('returns')->whereNotIn('returns.status', ReturnStatus::finishedValues());
    }

    private function serviceRequests(): Builder
    {
        return DB::table('service_requests')->whereNotIn('service_requests.status', ServiceRequestStatus::finishedValues());
    }
}
