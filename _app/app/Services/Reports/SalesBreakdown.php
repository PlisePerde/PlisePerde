<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Enums\SalesDateBasis;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Sold order lines by product and sold orders by payment method, added up by the database; currencies stay apart (CC-04).
 */
final readonly class SalesBreakdown
{
    private const int TOP_PRODUCTS = 20;

    public function __construct(private GeneralSettings $general) {}

    /**
     * @return list<stdClass> product, currency_code, quantity, net_minor, total_minor; the largest quantity first
     */
    public function products(CarbonImmutable $from, CarbonImmutable $to, SalesDateBasis $basis = SalesDateBasis::OrderDate): array
    {
        return array_values($this->sold($from, $to, $basis)->join('order_items as i', 'i.order_id', '=', 'orders.id')
            ->groupBy('i.product_title_snapshot', 'orders.currency_code')
            ->selectRaw('i.product_title_snapshot as product, orders.currency_code, sum(i.quantity) as quantity, sum(i.net_minor) as net_minor, sum(i.total_minor) as total_minor')
            ->orderByDesc('quantity')->orderBy('product')->limit(self::TOP_PRODUCTS)->get()->all());
    }

    /**
     * @return list<stdClass> payment_method, currency_code, orders_count, total_minor
     */
    public function paymentMethods(CarbonImmutable $from, CarbonImmutable $to, SalesDateBasis $basis = SalesDateBasis::OrderDate): array
    {
        return array_values($this->sold($from, $to, $basis)->groupBy('orders.payment_method', 'orders.currency_code')
            ->selectRaw('orders.payment_method, orders.currency_code, count(*) as orders_count, sum(orders.total_minor) as total_minor')
            ->orderByDesc('orders_count')->orderBy('orders.payment_method')->get()->all());
    }

    private function sold(CarbonImmutable $from, CarbonImmutable $to, SalesDateBasis $basis): Builder
    {
        $timezone = $this->general->timezone;

        // Free orders (samples, warranty parts) are no sales.
        return DB::table('orders')->whereIn('orders.status', OrderStatus::soldValues())->where('orders.total_minor', '>', 0)
            ->whereBetween('orders.'.$basis->column(), [$from->shiftTimezone($timezone)->startOfDay()->utc(), $to->shiftTimezone($timezone)->endOfDay()->utc()]);
    }
}
