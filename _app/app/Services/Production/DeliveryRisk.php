<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Whether the delivery date promised to the customer can still be kept (URT-27, production.md §3): the latest day of
 * today's plan of the unfinished jobs, plus packing and the order carrier's transit, compared with the promised date.
 * Nothing is moved or told to the customer here.
 */
final readonly class DeliveryRisk
{
    private const array FINISHED = [ProductionJobStatus::Done, ProductionJobStatus::QcPassed, ProductionJobStatus::Cancelled];

    public function __construct(private DeliveryDateEstimator $dates, private DeliveryEstimator $estimator) {}

    /**
     * @return CarbonImmutable|null the latest delivery day now expected; null when it cannot be told (no job open, no carrier, not planned)
     */
    public function expectedLatest(Order $order): ?CarbonImmutable
    {
        $jobs = DB::table('production_jobs')->where('order_id', $order->id)->whereNotIn('status', array_map(static fn (ProductionJobStatus $status): string => $status->value, self::FINISHED));
        $end = (clone $jobs)->max('scheduled_date');
        $transit = $this->dates->transitDays((int) $order->zone_id, $order->getAttribute('carrier_code'));

        if (! is_string($end) || $transit === null || (clone $jobs)->whereNull('scheduled_date')->exists()) {
            return null;
        }

        // A planned day that already passed without the job finishing cannot be the end any more.
        $today = CarbonImmutable::today();
        $day = CarbonImmutable::parse($end);

        return $this->estimator->estimate($day->lessThan($today) ? $today : $day, $transit['min'], $transit['max'])['latest'];
    }

    /**
     * Whether the order is expected after the day it was promised for.
     */
    public function isLate(Order $order): bool
    {
        $promised = $order->getAttribute('promised_delivery_date');
        $expected = $promised === null ? null : $this->expectedLatest($order);

        return $expected instanceof CarbonImmutable && $expected->toDateString() > CarbonImmutable::parse((string) $promised)->toDateString();
    }

    /**
     * Ids of the open orders now expected after their promised date.
     *
     * @return list<int>
     */
    public function lateOrderIds(): array
    {
        $orders = Order::query()->whereIn('status', OrderStatus::unpackedValues())->whereNotNull('promised_delivery_date')
            ->whereExists(static fn ($jobs) => $jobs->selectRaw('1')->from('production_jobs')->whereColumn('production_jobs.order_id', 'orders.id'))->get();

        return array_values($orders->filter(fn (Order $order): bool => $this->isLate($order))->map(static fn (Order $order): int => $order->id)->all());
    }
}
