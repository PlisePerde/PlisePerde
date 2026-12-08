<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What a cross-border carrier needs per line of a shipment (KRG-35): HS code and country of origin from the product, and
 * the declared value without VAT from the sold line. A missing code is returned as null, never guessed; which documents
 * (ETGB) are required is decided with the accountant.
 */
final class ShipmentCustomsData
{
    /**
     * @return list<array{description: string, quantity: int, hs_code: string|null, origin_country_code: string|null, value_minor: int, currency_code: string}>
     */
    public function lines(string $shipmentPublicId): array
    {
        return array_values(DB::table('shipments as s')->join('shipment_items as si', 'si.shipment_id', '=', 's.id')->join('order_items as i', 'i.id', '=', 'si.order_item_id')
            ->join('orders as o', 'o.id', '=', 's.order_id')->leftJoin('products as p', 'p.id', '=', 'i.product_id')->where('s.public_id', $shipmentPublicId)->orderBy('i.line_no')
            ->get(['i.product_title_snapshot', 'i.net_minor', 'i.quantity as ordered', 'si.quantity', 'p.hs_code', 'p.origin_country_code', 'o.currency_code'])
            ->map(static fn (stdClass $line): array => [
                'description' => (string) $line->product_title_snapshot, 'quantity' => (int) $line->quantity,
                'hs_code' => $line->hs_code === null ? null : (string) $line->hs_code, 'origin_country_code' => $line->origin_country_code === null ? null : (string) $line->origin_country_code,
                // The line's net value, in proportion to the units in this parcel (half up).
                'value_minor' => intdiv((int) $line->net_minor * (int) $line->quantity * 2 + (int) $line->ordered, 2 * (int) $line->ordered),
                'currency_code' => (string) $line->currency_code,
            ])->all());
    }
}
