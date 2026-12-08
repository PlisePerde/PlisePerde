<?php

declare(strict_types=1);

namespace App\Actions\Service;

use App\Actions\Orders\PlaceReplacementOrder;
use App\Enums\PaymentMethod;
use App\Exceptions\Service\ServiceRequestException;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Orders\OrderCustomerData;
use App\Services\Orders\ZeroTotalSettlement;
use App\Services\Service\ServiceRequestWorkflow;
use Illuminate\Support\Facades\DB;

/**
 * A part sent under warranty leaves stock through a service order that costs nothing (IAD-79): priced like any staff order,
 * credited in full, shipped at the shop's cost to the original address, tied to the original order and to the request. A
 * replaced part keeps the original warranty (IAD-68).
 */
final readonly class CreateWarrantyPartOrder
{
    public function __construct(private PlaceReplacementOrder $placeOrder, private OrderCustomerData $customers, private ZeroTotalSettlement $settlement, private ServiceRequestWorkflow $workflow) {}

    public function isOpen(ServiceRequest $request): bool
    {
        return $request->warranty_result === 'in_warranty' && $request->part_order_id === null && in_array($request->status, ['triaged', 'part_shipped'], true);
    }

    /**
     * @param  list<array{product_id: int, variant_id: int, width_mm: ?int, height_mm: ?int, option_ids: list<int>, quantity: int}>  $lines
     */
    public function handle(ServiceRequest $request, array $lines, User $actor): Order
    {
        if (! $this->isOpen($request) || $lines === []) {
            throw ServiceRequestException::notAllowed($request->status, 'part_order');
        }

        return DB::transaction(function () use ($request, $lines, $actor): Order {
            $locked = ServiceRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $this->isOpen($locked)) {
                throw ServiceRequestException::notAllowed($locked->status, 'part_order');
            }

            $original = Order::query()->findOrFail($locked->order_id);
            $order = $this->placeOrder->handle($this->customers->of($original), $lines, PaymentMethod::BankTransfer, $actor, $original->id, PHP_INT_MAX, zoneId: $original->zone_id);

            if ($order->total_minor !== 0) {
                throw ServiceRequestException::partOrderNotFree();
            }

            if ($original->user_id !== null) {
                DB::table('orders')->where('id', $order->id)->update(['user_id' => $original->user_id]);
            }

            $this->workflow->linkPartOrder($locked->public_id, $order->id, $actor->id);
            $this->settlement->settle($order->refresh(), $actor, 'Warranty part sent free of charge.');

            return $order->refresh();
        });
    }
}
