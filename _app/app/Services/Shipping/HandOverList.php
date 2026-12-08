<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Services\Reports\SpreadsheetText;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The list that goes with the parcels to the carrier: one row per shipment, without any personal data.
 */
final class HandOverList
{
    private const array HEADINGS = ['order', 'carrier', 'tracking', 'length_mm', 'width_mm', 'height_mm', 'weight_g'];

    /**
     * @param  list<int>  $shipmentIds
     */
    public function csv(array $shipmentIds): string
    {
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('The temporary export stream could not be opened.');
        }

        // A byte order mark, so a spreadsheet reads Turkish letters correctly.
        fwrite($stream, "\u{FEFF}");
        fputcsv($stream, array_map(static fn (string $key): string => (string) __('order_ops.shipments.list_columns.'.$key), self::HEADINGS), ';', '"', '');
        $rows = DB::table('shipments as s')->join('orders as o', 'o.id', '=', 's.order_id')->leftJoin('shipping_carriers as c', 'c.code_key', '=', 's.carrier_code')
            ->whereIn('s.id', $shipmentIds)->orderBy('s.id')->get(['o.order_number', 'c.name', 's.carrier_code', 's.tracking_number', 's.length_mm', 's.width_mm', 's.height_mm', 's.weight_g']);

        foreach ($rows as $row) {
            fputcsv($stream, SpreadsheetText::row([(string) $row->order_number, (string) ($row->name ?? $row->carrier_code), (string) $row->tracking_number, (int) $row->length_mm, (int) $row->width_mm, (int) $row->height_mm, (int) $row->weight_g]), ';', '"', '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
