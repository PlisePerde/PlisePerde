<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Services\Pricing\MoneyRounding;
use App\Services\Regions\BaseCurrency;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Gross margin per sold order line (`margin-report`, view_costs, SAT-29…SAT-32): revenue is the line's net amount (without
 * VAT, shipping or fees), converted to the base currency with the rate copied onto the order; cost is the material of the
 * line (LineMaterialCost). Lines with an unknown cost stay out of the totals, estimated lines are totalled apart, so the
 * margin is never flattered by missing or guessed data. Service lines carry no material and are not part of the report.
 */
final readonly class MarginReport
{
    public function __construct(private BaseCurrency $baseCurrency, private GeneralSettings $general, private LineMaterialCost $costs, private MoneyRounding $rounding, private RefundedAmounts $refunds, private OperatingCosts $operating) {}

    /**
     * @return array{
     *     lines: list<array{number: string, day: string, order_public_id: string, line_no: int, product: string, revenue_minor: int, refunded_minor: int, cost_minor: int|null, margin_basis_points: int|null, estimated: bool}>,
     *     refunded_minor: int, net_revenue_minor: int, costed_refunded_minor: int, net_margin_minor: int, net_margin_basis_points: int|null,
     *     revenue_minor: int, cost_minor: int, margin_minor: int, margin_basis_points: int|null, costed: int, unknown: int,
     *     estimated: int, estimated_revenue_minor: int, estimated_cost_minor: int,
     *     labor_cost_minor: int, shipping_cost_minor: int, operating_margin_minor: int, operating_margin_basis_points: int|null
     * }
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to, bool $priceListOnly = false): array
    {
        $start = $from->shiftTimezone($this->general->timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($this->general->timezone)->endOfDay()->utc();
        $totals = ['revenue_minor' => 0, 'cost_minor' => 0, 'costed' => 0, 'unknown' => 0, 'estimated' => 0, 'estimated_revenue_minor' => 0, 'estimated_cost_minor' => 0, 'refunded_minor' => 0, 'net_revenue_minor' => 0, 'costed_refunded_minor' => 0, 'labor_cost_minor' => 0, 'shipping_cost_minor' => 0];
        $lines = [];

        // Orders are read 500 at a time (the screen limits the range, exports.sales_report_max_days), their lines and the
        // material movements in grouped queries per batch.
        DB::table('orders')->whereBetween('created_at', [$start, $end])->whereIn('status', OrderStatus::soldValues())
            ->select(['id', 'public_id', 'order_number', 'created_at', 'currency_code', 'currency_exponent', 'fx_rate_numerator', 'fx_rate_denominator'])
            ->chunkById(500, function (Collection $orders) use (&$totals, &$lines, $priceListOnly): void {
                $byOrder = $orders->keyBy('id');
                $items = DB::table('order_items')->whereIn('order_id', $orders->pluck('id')->all())->where('item_kind', '<>', ProductType::Service->value)->orderBy('order_id')->orderBy('line_no')
                    ->get(['id', 'order_id', 'line_no', 'product_title_snapshot', 'net_minor', 'production_snapshot']);
                $costs = $this->costs->for($items, $priceListOnly);
                $refunded = $this->refunds->netByLine($items->pluck('id')->all());
                $shipping = $this->operating->shippingByOrder($orders->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all());
                $orderNet = $this->operating->netByOrder($items);

                foreach ($items as $item) {
                    $order = $byOrder->get($item->order_id);
                    $revenue = $this->inBaseCurrency((int) $item->net_minor, $order);
                    ['cost' => $cost, 'estimated' => $estimated] = $costs[(int) $item->id];

                    if ($revenue === null || $cost === null) {
                        $totals['unknown']++;
                    } elseif ($estimated) {
                        $totals['estimated']++;
                        $totals['estimated_revenue_minor'] += $revenue;
                        $totals['estimated_cost_minor'] += $cost;
                    } else {
                        $totals['costed']++;
                        $totals['revenue_minor'] += $revenue;
                        $totals['cost_minor'] += $cost;
                        // Labour and carrier cost are charged to measured lines only, like the material (ADR 0689).
                        $totals['labor_cost_minor'] += $this->operating->laborPerLine();
                        $totals['shipping_cost_minor'] += $this->operating->share($shipping[(int) $item->order_id] ?? 0, (int) $item->net_minor, $orderNet[(int) $item->order_id] ?? 0);
                    }

                    $givenBack = $revenue === null ? 0 : $this->inBaseCurrency($refunded[(int) $item->id] ?? 0, $order) ?? 0;
                    $totals['refunded_minor'] += $givenBack;
                    // Money given back on a measured line lowers its margin; the material stays spent (B-10, SAT-30a).
                    $totals['costed_refunded_minor'] += $cost !== null && ! $estimated ? $givenBack : 0;
                    $totals['net_revenue_minor'] += ($revenue ?? 0) - $givenBack;

                    $lines[] = [
                        'number' => (string) $order?->order_number, 'day' => $order === null ? '' : CarbonImmutable::parse((string) $order->created_at, 'UTC')->setTimezone($this->general->timezone)->toDateString(), 'order_public_id' => (string) $order?->public_id, 'line_no' => (int) $item->line_no, 'product' => (string) $item->product_title_snapshot,
                        'revenue_minor' => $revenue ?? 0, 'refunded_minor' => $givenBack, 'cost_minor' => $cost, 'estimated' => $cost !== null && $estimated,
                        'margin_basis_points' => $revenue !== null && $cost !== null ? $this->basisPoints($revenue, $cost) : null,
                    ];
                }
            });

        return [
            'lines' => $lines,
            'margin_minor' => $totals['revenue_minor'] - $totals['cost_minor'],
            'margin_basis_points' => $this->basisPoints($totals['revenue_minor'], $totals['cost_minor']),
            'net_margin_minor' => $totals['revenue_minor'] - $totals['costed_refunded_minor'] - $totals['cost_minor'],
            'net_margin_basis_points' => $this->basisPoints($totals['revenue_minor'] - $totals['costed_refunded_minor'], $totals['cost_minor']),
            'operating_margin_minor' => $totals['revenue_minor'] - $totals['cost_minor'] - $totals['labor_cost_minor'] - $totals['shipping_cost_minor'],
            'operating_margin_basis_points' => $this->basisPoints($totals['revenue_minor'], $totals['cost_minor'] + $totals['labor_cost_minor'] + $totals['shipping_cost_minor']),
        ] + $totals;
    }

    /**
     * The same lines added up per product. Revenue and cost count measured lines only, as the totals do; the others are
     * counted apart. The weakest margin comes first.
     *
     * @param  list<array{product: string, revenue_minor: int, cost_minor: int|null, estimated: bool}>  $lines
     * @return list<array{product: string, revenue_minor: int, cost_minor: int, margin_basis_points: int|null, outside: int}>
     */
    public function byProduct(array $lines): array
    {
        $products = [];

        foreach ($lines as $line) {
            $row = $products[$line['product']] ?? ['product' => $line['product'], 'revenue_minor' => 0, 'cost_minor' => 0, 'margin_basis_points' => null, 'outside' => 0];

            if ($line['cost_minor'] === null || $line['estimated']) {
                $row['outside']++;
            } else {
                $row['revenue_minor'] += $line['revenue_minor'];
                $row['cost_minor'] += $line['cost_minor'];
            }

            $products[$line['product']] = $row;
        }

        foreach ($products as $name => $row) {
            $products[$name]['margin_basis_points'] = $this->basisPoints($row['revenue_minor'], $row['cost_minor']);
        }

        $rows = array_values($products);
        usort($rows, static fn (array $one, array $other): int => [$one['margin_basis_points'] ?? PHP_INT_MAX, $one['product']] <=> [$other['margin_basis_points'] ?? PHP_INT_MAX, $other['product']]);

        return $rows;
    }

    /**
     * The same lines added up per shop day, oldest first; measured lines only, as the totals do.
     *
     * @param  list<array{day: string, revenue_minor: int, cost_minor: int|null, estimated: bool}>  $lines
     * @return array<string, array{revenue_minor: int, cost_minor: int}> day (Y-m-d) => figures
     */
    public function byDay(array $lines): array
    {
        $days = [];

        foreach ($lines as $line) {
            if ($line['cost_minor'] === null || $line['estimated'] || $line['day'] === '') {
                continue;
            }

            $days[$line['day']] ??= ['revenue_minor' => 0, 'cost_minor' => 0];
            $days[$line['day']]['revenue_minor'] += $line['revenue_minor'];
            $days[$line['day']]['cost_minor'] += $line['cost_minor'];
        }

        ksort($days);

        return $days;
    }

    /**
     * An order in another currency is converted with the rate copied onto it (1 unit = numerator / denominator base units,
     * SAT-32, BLG-17); null when such an order carries no rate copy.
     */
    private function inBaseCurrency(int $minor, ?stdClass $order): ?int
    {
        if (! $order instanceof stdClass || $order->currency_code === $this->baseCurrency->code()) {
            return $minor;
        }

        if ($order->fx_rate_numerator === null || $order->fx_rate_denominator === null) {
            return null;
        }

        $shift = $this->baseCurrency->exponent() - (int) $order->currency_exponent;
        $scale = 10 ** abs($shift);

        return $this->rounding->ratio(
            bcmul(bcmul((string) $minor, (string) (int) $order->fx_rate_numerator, 0), (string) ($shift >= 0 ? $scale : 1), 0),
            (int) $order->fx_rate_denominator * ($shift >= 0 ? 1 : $scale),
        );
    }

    /**
     * Margin share in basis points, rounded half up (towards plus infinity); null without revenue.
     */
    private function basisPoints(int $revenue, int $cost): ?int
    {
        if ($revenue <= 0) {
            return null;
        }

        $dividend = ($revenue - $cost) * 20000 + $revenue;

        return intdiv($dividend, 2 * $revenue) - ($dividend % (2 * $revenue) < 0 ? 1 : 0);
    }
}
