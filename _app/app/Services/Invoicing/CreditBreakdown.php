<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The refunded lines behind a credit document (TCB-20): the refund's line rows with their stored tax and the outbound delivery
 * cost, when together they make up the whole refund. A refund of a bare amount (goodwill, compensation) has no breakdown.
 */
final readonly class CreditBreakdown
{
    private const string KEY_PREFIX = 'invoice:credit:';

    /**
     * @return array{items: list<stdClass>, shipping_gross: int, shipping_tax: int, tax: int}|null
     */
    public function ofRefund(string $refundPublicId): ?array
    {
        $refund = DB::table('refunds')->where('public_id', $refundPublicId)->first(['id', 'amount_minor', 'shipping_refund_minor', 'shipping_tax_refund_minor']);

        if ($refund === null) {
            return null;
        }

        $items = array_values(DB::table('refund_items as ri')->join('order_items as oi', 'oi.id', '=', 'ri.order_item_id')->where('ri.refund_id', $refund->id)->orderBy('oi.line_no')
            ->get(['ri.order_item_id', 'ri.quantity', 'ri.amount_minor', 'ri.tax_minor', 'oi.sku_snapshot', 'oi.product_title_snapshot', 'oi.variant_title_snapshot'])->all());
        $covered = array_sum(array_map(static fn (stdClass $item): int => (int) $item->amount_minor, $items)) + (int) $refund->shipping_refund_minor;

        if ($items === [] || $covered !== (int) $refund->amount_minor) {
            return null;
        }

        return [
            'items' => $items,
            'shipping_gross' => (int) $refund->shipping_refund_minor,
            'shipping_tax' => (int) $refund->shipping_tax_refund_minor,
            'tax' => array_sum(array_map(static fn (stdClass $item): int => (int) $item->tax_minor, $items)) + (int) $refund->shipping_tax_refund_minor,
        ];
    }

    /**
     * The refund a credit document belongs to, or null for another kind of document.
     */
    public function refundOf(string $operationKey): ?string
    {
        return str_starts_with($operationKey, self::KEY_PREFIX) ? substr($operationKey, strlen(self::KEY_PREFIX)) : null;
    }
}
