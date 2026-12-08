<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The paid, unshipped orders whose promised delivery day has passed or can no longer be kept, worked out for all of them at
 * once: the number of queries follows the carriers and planned days, not the number of orders (the rule of DeliveryRisk).
 */
final readonly class DeliveryPromises
{
    private const array UNSHIPPED = [OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed];

    private const array FINISHED = [ProductionJobStatus::Done, ProductionJobStatus::QcPassed, ProductionJobStatus::Cancelled];

    public function __construct(private DeliveryDateEstimator $dates, private DeliveryEstimator $estimator, private ShopClock $clock) {}

    /**
     * @return array{overdue: array<int, string>, at_risk: array<int, string>} order id => promised day (Y-m-d)
     */
    public function broken(): array
    {
        $today = $this->clock->today();
        $statuses = array_map(static fn (OrderStatus $status): string => $status->value, self::UNSHIPPED);
        $overdue = DB::table('orders')->whereIn('status', $statuses)->whereNotNull('promised_delivery_date')->whereDate('promised_delivery_date', '<', $today)
            ->pluck('promised_delivery_date', 'id')->map(static fn (mixed $day): string => substr((string) $day, 0, 10))->all();

        $finished = array_map(static fn (ProductionJobStatus $status): string => $status->value, self::FINISHED);
        $planned = DB::table('orders as o')->join('production_jobs as j', 'j.order_id', '=', 'o.id')
            ->whereIn('o.status', $statuses)->whereNotNull('o.promised_delivery_date')->whereDate('o.promised_delivery_date', '>=', $today)
            ->whereNotIn('j.status', $finished)->groupBy('o.id', 'o.zone_id', 'o.carrier_code', 'o.promised_delivery_date')
            ->selectRaw('o.id as id, o.zone_id as zone_id, o.carrier_code as carrier_code, o.promised_delivery_date as promised, max(j.scheduled_date) as ends, count(*) as jobs, count(j.scheduled_date) as dated')
            ->get();

        return ['overdue' => $overdue, 'at_risk' => $this->atRisk($planned->all(), $today)];
    }

    /**
     * @param  array<int, stdClass>  $planned
     * @return array<int, string>
     */
    private function atRisk(array $planned, string $today): array
    {
        $transits = [];
        $latest = [];
        $atRisk = [];

        foreach ($planned as $order) {
            // An open job without a planned day leaves the end unknown.
            if ($order->ends === null || (int) $order->dated !== (int) $order->jobs) {
                continue;
            }

            $route = $order->zone_id.'|'.$order->carrier_code;
            $transits[$route] ??= $this->dates->transitDays((int) $order->zone_id, $order->carrier_code === null ? null : (string) $order->carrier_code) ?? false;

            if ($transits[$route] === false) {
                continue;
            }

            // A planned day that already passed without the job finishing cannot be the end any more.
            $end = max(substr((string) $order->ends, 0, 10), $today);
            $expected = $latest[$route.'|'.$end] ??= $this->estimator->estimate(CarbonImmutable::parse($end), $transits[$route]['min'], $transits[$route]['max'])['latest']->toDateString();
            $promised = substr((string) $order->promised, 0, 10);

            if ($expected > $promised) {
                $atRisk[(int) $order->id] = $promised;
            }
        }

        return $atRisk;
    }
}
