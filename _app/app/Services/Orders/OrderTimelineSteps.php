<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The steps of the order-timeline component for one order: the stages that really happened (from the status history), the one the
 * order is in now and the stages still ahead. A stage the order skipped is not listed; a cancelled order ends in a failed step,
 * and a payment that arrived is named so instead of "awaiting payment".
 */
final readonly class OrderTimelineSteps
{
    /**
     * The usual path of an order, in order; "completed" closes the same stage as "delivered".
     *
     * @var list<OrderStatus>
     */
    private const array PATH = [
        OrderStatus::PendingPayment,
        OrderStatus::Placed,
        OrderStatus::InProduction,
        OrderStatus::QualityCheck,
        OrderStatus::Packed,
        OrderStatus::Shipped,
        OrderStatus::Delivered,
    ];

    /**
     * @return list<array{label: string, state: string, at: string|null}>
     */
    public function for(Order $order): array
    {
        $reached = $this->reachedAt($order);
        $status = $order->status === OrderStatus::Completed ? OrderStatus::Delivered : $order->status;
        $cancelled = $status === OrderStatus::Cancelled;
        $current = array_search($status, self::PATH, true);
        $steps = [];

        foreach (self::PATH as $index => $stage) {
            $happened = array_key_exists($stage->value, $reached);

            if ($stage === OrderStatus::PendingPayment && $order->total_minor === 0) {
                continue;
            }

            if ($cancelled) {
                $state = $happened ? 'complete' : null;
            } elseif ($index < $current) {
                $state = $happened ? 'complete' : null;
            } else {
                $state = $index === $current ? ($stage === OrderStatus::Delivered ? 'complete' : 'current') : 'upcoming';
            }

            if ($state !== null) {
                $steps[] = ['label' => $this->label($stage, $state), 'state' => $state, 'at' => $reached[$stage->value] ?? null];
            }
        }

        if ($cancelled) {
            $steps[] = ['label' => (string) __('order_statuses.'.OrderStatus::Cancelled->value), 'state' => 'failed', 'at' => $reached[OrderStatus::Cancelled->value] ?? null];
        }

        return $steps;
    }

    /**
     * The name of a stage; the waiting for the payment, once over, reads as the payment that arrived.
     */
    private function label(OrderStatus $stage, string $state): string
    {
        return $stage === OrderStatus::PendingPayment && $state === 'complete'
            ? (string) __('order_page.payment_state.received')
            : (string) __('order_statuses.'.$stage->value);
    }

    /**
     * The first moment each status was entered, as a UTC ISO string.
     *
     * @return array<string, string>
     */
    private function reachedAt(Order $order): array
    {
        $reached = [];

        foreach (DB::table('order_status_history')->where('order_id', $order->id)->orderBy('occurred_at')->orderBy('id')->get(['to_status', 'occurred_at']) as $row) {
            $reached[(string) $row->to_status] ??= CarbonImmutable::parse((string) $row->occurred_at, 'UTC')->toIso8601String();
        }

        return $reached;
    }
}
