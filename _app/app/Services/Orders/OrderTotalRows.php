<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The totals as the customer pays them, with VAT in every row like the payment page (AKIS-01): the lines already carry VAT, so the
 * subtotal, the discount and the shipping are the gross figures that add up to the total. The order page and the order e-mails
 * print these same rows, so no two places can show different amounts for one order.
 */
final class OrderTotalRows
{
    /**
     * @return list<array{key: string, minor: int}>
     */
    public function for(Order $order): array
    {
        $items = DB::table('order_items')->where('order_id', $order->id)->get(['net_minor', 'discount_minor', 'total_minor']);
        $itemsGross = (int) $items->sum('total_minor');
        $discountGross = (int) $items->sum(static fn (stdClass $item): int => (int) $item->net_minor > 0 ? intdiv((int) $item->discount_minor * (int) $item->total_minor * 2 + (int) $item->net_minor, 2 * (int) $item->net_minor) : (int) $item->discount_minor);
        $fee = (int) $order->getAttribute('cash_on_delivery_fee_minor');
        $rows = [
            'subtotal' => $itemsGross + $discountGross,
            'discount' => -1 * $discountGross,
            'shipping' => $order->total_minor - $itemsGross - $fee,
            'cash_on_delivery_fee' => $fee,
            'tax' => $order->tax_minor,
            'total' => $order->total_minor,
        ];
        $totals = [];

        foreach ($rows as $key => $minor) {
            if ((int) $minor !== 0 || in_array($key, ['subtotal', 'tax', 'total'], true)) {
                $totals[] = ['key' => $key, 'minor' => (int) $minor];
            }
        }

        return $totals;
    }
}
