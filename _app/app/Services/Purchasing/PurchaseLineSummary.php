<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Services\Inventory\MaterialQuantity;
use Illuminate\Support\Facades\DB;

/**
 * One purchase order line as the person at the goods door reads it: the material by code and name, and what was ordered,
 * already received and still expected, each with its unit.
 */
final class PurchaseLineSummary
{
    public function of(int $itemId): string
    {
        $line = DB::table('purchase_order_items as i')->join('materials as m', 'm.id', '=', 'i.material_id')->where('i.id', $itemId)
            ->first(['m.code_key', 'm.name', 'm.unit', 'i.ordered_qty', 'i.received_qty', 'i.cancelled_qty']);

        if ($line === null) {
            return '—';
        }

        $quantity = static fn (int $value): string => MaterialQuantity::format($value, (string) $line->unit);

        return $line->code_key.' · '.$line->name.' — '.__('purchase_detail.line_totals', [
            'ordered' => $quantity((int) $line->ordered_qty),
            'received' => $quantity((int) $line->received_qty),
            'remaining' => $quantity(max(0, (int) $line->ordered_qty - (int) $line->received_qty - (int) $line->cancelled_qty)),
        ]);
    }
}
