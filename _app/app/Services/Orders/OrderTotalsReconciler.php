<?php

declare(strict_types=1);

namespace App\Services\Orders;

use Illuminate\Support\Facades\DB;

/**
 * The sum equations a database constraint cannot hold (docs/04-database/contract.md, SCO-10): the order's subtotal, discount and
 * tax are the sums of its lines (plus the shipping VAT lines), and every line's tax is the sum of its tax components. Reading
 * only; a finding is a defect that a person has to look at, never something the command rewrites.
 */
final class OrderTotalsReconciler
{
    /**
     * @return list<array{order_id: int, check: string, expected: int, actual: int}>
     */
    public function findings(): array
    {
        return [...$this->headerFindings(), ...$this->lineTaxFindings()];
    }

    /**
     * The order header against its lines and shipping VAT lines.
     *
     * @return list<array{order_id: int, check: string, expected: int, actual: int}>
     */
    public function headerFindings(): array
    {
        $rows = DB::table('orders as o')
            ->select('o.id', 'o.subtotal_minor', 'o.discount_minor', 'o.tax_minor')
            ->selectRaw('(select coalesce(sum(i.line_subtotal_minor), 0) from order_items i where i.order_id = o.id) as line_subtotals')
            ->selectRaw('(select coalesce(sum(i.discount_minor), 0) from order_items i where i.order_id = o.id) as line_discounts')
            ->selectRaw('(select coalesce(sum(i.tax_minor), 0) from order_items i where i.order_id = o.id) as line_taxes')
            ->selectRaw('(select coalesce(sum(s.tax_minor), 0) from order_shipping_tax_lines s where s.order_id = o.id) as shipping_taxes')
            ->orderBy('o.id')
            ->cursor();
        $findings = [];

        foreach ($rows as $row) {
            $checks = [
                'subtotal_vs_lines' => [(int) $row->line_subtotals, (int) $row->subtotal_minor],
                'discount_vs_lines' => [(int) $row->line_discounts, (int) $row->discount_minor],
                'tax_vs_lines_and_shipping' => [(int) $row->line_taxes + (int) $row->shipping_taxes, (int) $row->tax_minor],
            ];

            foreach ($checks as $check => [$expected, $actual]) {
                if ($expected !== $actual) {
                    $findings[] = ['order_id' => (int) $row->id, 'check' => $check, 'expected' => $expected, 'actual' => $actual];
                }
            }
        }

        return $findings;
    }

    /**
     * Each line's tax against the sum of its tax components.
     *
     * @return list<array{order_id: int, check: string, expected: int, actual: int}>
     */
    public function lineTaxFindings(): array
    {
        $rows = DB::table('order_items as i')
            ->select('i.id', 'i.order_id', 'i.tax_minor')
            ->selectRaw('(select coalesce(sum(t.tax_minor), 0) from order_item_tax_lines t where t.order_item_id = i.id) as components')
            ->orderBy('i.id')
            ->cursor();
        $findings = [];

        foreach ($rows as $row) {
            if ((int) $row->components !== (int) $row->tax_minor) {
                $findings[] = ['order_id' => (int) $row->order_id, 'check' => 'line_'.$row->id.'_tax_vs_components', 'expected' => (int) $row->components, 'actual' => (int) $row->tax_minor];
            }
        }

        return $findings;
    }
}
