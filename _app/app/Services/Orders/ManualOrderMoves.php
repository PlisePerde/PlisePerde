<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Enums\StaffRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The status moves a person may make by hand on the order page (SPR-05, SPR-11…SPR-17, roles-permissions §3.2). Every other move
 * of the transition table has its own door that checks what the move needs: `placed` comes only from a verified payment, a bank
 * transfer or cash-on-delivery approval or a zero total; `packed` from the packing action; `shipped` and `delivered` from the
 * shipment (carrier or staff) and the installation confirmation; `cancelled` from the cancellation action.
 */
final readonly class ManualOrderMoves
{
    /** Roles that may make every offered move; the workshop only reports its own progress. */
    private const array FULL_ROLES = [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::Sales];

    public function __construct(private OpenReturnCases $openCases) {}

    /**
     * @return list<OrderStatus>
     */
    public function targets(Order $order, User $actor): array
    {
        $targets = array_values(array_filter($order->status->next(), fn (OrderStatus $to): bool => $this->isHandMove($order, $to)));

        if ($this->hasFullRights($actor)) {
            return $targets;
        }

        if (! $actor->hasRole(StaffRole::Workshop->value)) {
            return [];
        }

        return array_values(array_filter($targets, static fn (OrderStatus $to): bool => $order->status === OrderStatus::InProduction && $to === OrderStatus::QualityCheck));
    }

    public function hasFullRights(User $actor): bool
    {
        return $actor->hasAnyRole(array_map(static fn (StaffRole $role): string => $role->value, self::FULL_ROLES));
    }

    /**
     * Whether the order's progress comes from its workshop jobs (SPR-12); then nobody moves production states by hand.
     */
    public function followsProductionJobs(Order $order): bool
    {
        return DB::table('production_jobs')->where('order_id', $order->id)->where('status', '<>', ProductionJobStatus::Cancelled->value)->exists();
    }

    private function isHandMove(Order $order, OrderStatus $to): bool
    {
        return match ($to) {
            OrderStatus::InProduction, OrderStatus::QualityCheck => ! $this->followsProductionJobs($order),
            OrderStatus::Completed => ! $this->openCases->exist($order->id),
            default => false,
        };
    }
}
