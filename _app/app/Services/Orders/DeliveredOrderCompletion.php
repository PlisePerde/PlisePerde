<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Order;
use App\Settings\OrderSettings;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Moves delivered orders to `completed` once `orders.complete_after_days` have passed since the delivery was recorded (Q-57)
 * and no return or service request is open (SPR-16).
 * An order that changed while the run was going (a lost race) is left for the next run.
 */
final readonly class DeliveredOrderCompletion
{
    private const string REASON = 'auto_completed';

    public function __construct(private OrderStatusTransitionService $transitions, private OrderSettings $settings, private OpenReturnCases $openCases) {}

    /**
     * @return int how many orders were completed
     */
    public function complete(): int
    {
        $cutoff = now()->subDays($this->settings->complete_after_days);
        $completed = 0;

        $delivered = DB::table('orders as o')
            ->join('order_status_history as h', static function ($join): void {
                $join->on('h.order_id', '=', 'o.id')->where('h.to_status', '=', OrderStatus::Delivered->value);
            })
            ->where('o.status', OrderStatus::Delivered->value)
            ->groupBy('o.id')
            ->havingRaw('MAX(h.occurred_at) <= ?', [$cutoff]);
        // SPR-16: an open return or service request keeps the order delivered until it is settled.
        $ids = $this->openCases->excludeFrom($delivered, 'o')->pluck('o.id');

        foreach ($ids as $id) {
            try {
                $order = Order::query()->find((int) $id);

                if ($order === null) {
                    continue;
                }

                $this->transitions->transition($order, OrderStatus::Completed, self::REASON, 'system');
                $completed++;
            } catch (InvalidOrderTransitionException) {
                continue;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $completed;
    }
}
