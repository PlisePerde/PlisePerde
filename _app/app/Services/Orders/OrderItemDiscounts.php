<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Services\Pricing\Allocation;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Keeps the per promotion parts of an order line's discount equal to the line's discount (SMK-05) when a later step, such as a
 * measurement, lowers it: the parts shrink in proportion.
 */
final readonly class OrderItemDiscounts
{
    public function resize(int $orderItemId, int $discountMinor): void
    {
        $rows = DB::table('order_item_discounts')->where('order_item_id', $orderItemId)->orderBy('sequence')->get()->values();
        $weights = array_values($rows->map(static fn (stdClass $row): int => (int) $row->amount_minor)->all());

        if ($weights === [] || array_sum($weights) === $discountMinor) {
            return;
        }

        $parts = Allocation::byRatios($discountMinor, $weights);

        foreach ($rows as $index => $row) {
            if ($parts[$index] > 0) {
                DB::table('order_item_discounts')->where('id', $row->id)->update(['amount_minor' => $parts[$index]]);
            } else {
                DB::table('order_item_discounts')->where('id', $row->id)->delete();
            }
        }
    }
}
