<?php

declare(strict_types=1);

namespace App\Services\Customers\Dashboard;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShippingCarrier;
use App\Models\User;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Routing\StorePages;
use App\ValueObjects\Money;
use Illuminate\Database\Eloquent\Builder;

/**
 * The member's newest order that is still on its way (not delivered, completed or cancelled) with a step bar for the
 * account overview. One status-to-step table (STEPS) drives both the bar and its labels.
 */
final readonly class ActiveOrderTracker
{
    /** Step key => order statuses that sit on that step. */
    private const array STEPS = [
        'placed' => [OrderStatus::PendingPayment, OrderStatus::Placed],
        'in_production' => [OrderStatus::InProduction],
        'quality_check' => [OrderStatus::QualityCheck],
        'packed' => [OrderStatus::Packed],
        'shipped' => [OrderStatus::Shipped],
        'delivered' => [OrderStatus::Delivered, OrderStatus::Completed],
    ];

    public function __construct(private MoneyFormatter $money, private StorePages $pages, private ShopClock $clock) {}

    /**
     * The single definition of an active order: not yet delivered, completed or cancelled (newest first).
     *
     * @return Builder<Order>
     */
    public function query(User $user): Builder
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Completed, OrderStatus::Cancelled])
            ->orderByDesc('id');
    }

    /**
     * @return array{number: string, url: string, status: string, placed_at: string, total: string, carrier: string|null, tracking_number: string|null, steps: list<array{key: string, label: string, state: string}>}|null
     */
    public function for(User $user): ?array
    {
        $order = $this->query($user)->first();

        if (! $order instanceof Order) {
            return null;
        }

        $shipment = $order->status === OrderStatus::Shipped
            ? Shipment::query()->where('order_id', $order->id)->whereNotNull('tracking_number')->orderByDesc('id')->first()
            : null;

        return [
            'number' => $order->order_number,
            'url' => $this->pages->url('order.thanks', ['publicId' => $order->public_id]),
            'status' => (string) __('order_statuses.'.$order->status->value),
            'placed_at' => $order->created_at === null ? '' : $this->clock->longDate($order->created_at),
            'total' => $this->money->format(Money::ofMinor($order->total_minor, $order->currency_code, $order->currency_exponent), app()->getLocale()),
            'carrier' => $shipment instanceof Shipment && $shipment->carrier_code !== null ? (ShippingCarrier::query()->where('code_key', $shipment->carrier_code)->value('name') ?? $shipment->carrier_code) : null,
            'tracking_number' => $shipment?->tracking_number,
            'steps' => $this->steps($order->status),
        ];
    }

    /**
     * @return list<array{key: string, label: string, state: string}>
     */
    private function steps(OrderStatus $status): array
    {
        $current = 0;
        $position = 0;

        foreach (self::STEPS as $statuses) {
            if (in_array($status, $statuses, true)) {
                $current = $position;
            }

            $position++;
        }

        $steps = [];
        $position = 0;

        foreach (array_keys(self::STEPS) as $key) {
            $steps[] = [
                'key' => $key,
                'label' => (string) __('order_statuses.'.$key),
                'state' => match (true) {
                    $position < $current => 'done',
                    $position === $current => 'current',
                    default => 'todo',
                },
            ];
            $position++;
        }

        return $steps;
    }
}
