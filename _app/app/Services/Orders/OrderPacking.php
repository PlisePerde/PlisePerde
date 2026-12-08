<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\OrderTransitionReason;
use App\Enums\ProductionJobStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Packing (orders.md §1, `quality_check → packed`): the sizes and weights of the packages are recorded with the status change.
 * A made-to-measure order is packed only from quality control with every live job passed (SPR-12, production.md §3); an order of ready goods may
 * go straight from `placed`.
 */
final readonly class OrderPacking
{
    public function __construct(private OrderStatusTransitionService $transitions) {}

    public function isPossible(Order $order): bool
    {
        $ready = match ($order->status) {
            OrderStatus::QualityCheck => true,
            OrderStatus::Placed => ! DB::table('order_items')->where('order_id', $order->id)->where('item_kind', 'made_to_measure')->exists(),
            default => false,
        };

        return $ready && ! DB::table('production_jobs')->where('order_id', $order->id)
            ->whereNotIn('status', [ProductionJobStatus::QcPassed->value, ProductionJobStatus::Cancelled->value])->exists();
    }

    /**
     * @param  list<array{length_mm: int, width_mm: int, height_mm: int, weight_g: int}>  $packages
     *
     * @throws InvalidOrderTransitionException the order cannot be packed now, or a package has no size
     */
    public function pack(Order $order, array $packages, string $note, User $actor): Order
    {
        return DB::transaction(function () use ($order, $packages, $note, $actor): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $this->isPossible($locked) || $packages === [] || collect($packages)->contains(static fn (array $package): bool => min($package['length_mm'], $package['width_mm'], $package['height_mm'], $package['weight_g']) <= 0)) {
                throw InvalidOrderTransitionException::notAllowed($locked->status->value, OrderStatus::Packed->value);
            }

            $packed = $this->transitions->transition($locked, OrderStatus::Packed, OrderTransitionReason::Packed->value, 'admin', $actor->id, $note);
            $last = (int) DB::table('order_packages')->where('order_id', $locked->id)->max('package_no');

            foreach ($packages as $index => $package) {
                DB::table('order_packages')->insert([...$package, 'order_id' => $locked->id, 'package_no' => $last + $index + 1, 'packed_by_user_id' => $actor->id, 'created_at' => now()]);
            }

            return $packed;
        });
    }
}
