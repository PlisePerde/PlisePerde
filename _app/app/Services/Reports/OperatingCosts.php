<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Services\Pricing\MoneyRounding;
use App\Settings\PurchasingSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Labour and carrier cost of the measured lines of a margin report (ADR 0689, SAT-30). Labour is a flat amount per
 * produced line (`purchasing.labor_cost_per_line_minor`, 0 = not counted); carrier cost is what the shipments of the order
 * cost (`shipments.shipping_cost_minor`, base currency, cancelled shipments excluded) shared between its lines by net amount.
 */
final readonly class OperatingCosts
{
    public function __construct(private PurchasingSettings $settings, private MoneyRounding $rounding) {}

    public function laborPerLine(): int
    {
        return $this->settings->labor_cost_per_line_minor;
    }

    /**
     * Carrier cost of every given order, in the base currency; orders without a costed shipment are absent.
     *
     * @param  array<int, int>  $orderIds
     * @return array<int, int>
     */
    public function shippingByOrder(array $orderIds): array
    {
        $costs = [];

        foreach (DB::table('shipments')->whereIn('order_id', $orderIds)->where('status', '<>', 'cancelled')->whereNotNull('shipping_cost_minor')
            ->groupBy('order_id')->selectRaw('order_id, SUM(shipping_cost_minor) as cost')->get() as $row) {
            $costs[(int) $row->order_id] = (int) $row->cost;
        }

        return $costs;
    }

    /**
     * Net amount of all goods lines per order (the divisor of the carrier cost share).
     *
     * @param  Collection<int, stdClass>  $items
     * @return array<int, int>
     */
    public function netByOrder(Collection $items): array
    {
        $totals = [];

        foreach ($items as $item) {
            $totals[(int) $item->order_id] = ($totals[(int) $item->order_id] ?? 0) + (int) $item->net_minor;
        }

        return $totals;
    }

    /**
     * The share of an order's carrier cost that falls on one line, half up.
     */
    public function share(int $orderShipping, int $lineNet, int $orderNet): int
    {
        return $orderNet <= 0 || $orderShipping === 0 ? 0 : $this->rounding->ratio($orderShipping * $lineNet, $orderNet);
    }
}
