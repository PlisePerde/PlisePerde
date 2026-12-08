<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Shipping\Parcel;
use App\Enums\ProductType;
use App\Enums\ShipmentStatus;
use App\Exceptions\Shipping\ShippingException;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The packing screen's proposal (KRG-24): the lines of an order still to send and the next default package — one
 * made-to-measure unit on its own, otherwise all standard and sample lines in one box. Staff may change both.
 */
final readonly class ShipmentPlanner
{
    public function __construct(private PackageCalculator $packages) {}

    /**
     * @return array<int, array{item_id: int, line_no: int, title: string, kind: string, remaining: int}> keyed by order item id
     */
    public function remaining(int $orderId): array
    {
        $rows = [];

        foreach (DB::table('order_items as i')->where('i.order_id', $orderId)->where('i.item_kind', '<>', ProductType::Service->value)->orderBy('i.line_no')
            ->select('i.id', 'i.line_no', 'i.product_title_snapshot', 'i.item_kind', 'i.quantity')
            ->selectRaw('(select coalesce(sum(s.quantity), 0) from shipment_items s join shipments p on p.id = s.shipment_id where s.order_item_id = i.id and p.status not in (?, ?)) as sent', [ShipmentStatus::Cancelled->value, ShipmentStatus::ReturnedToSender->value])
            ->get() as $row) {
            $remaining = (int) $row->quantity - (int) $row->sent;

            if ($remaining > 0) {
                $rows[(int) $row->id] = ['item_id' => (int) $row->id, 'line_no' => (int) $row->line_no, 'title' => (string) $row->product_title_snapshot, 'kind' => (string) $row->item_kind, 'remaining' => $remaining];
            }
        }

        return $rows;
    }

    /**
     * @return array{quantities: array<int, int>, parcel: Parcel|null} the parcel is null when the package data is missing
     */
    public function nextPackage(int $orderId): array
    {
        $remaining = $this->remaining($orderId);
        $measured = array_find($remaining, static fn (array $line): bool => $line['kind'] === ProductType::MadeToMeasure->value);
        $quantities = $measured !== null
            ? [$measured['item_id'] => 1]
            : array_map(static fn (array $line): int => $line['remaining'], $remaining);

        return ['quantities' => $quantities, 'parcel' => $this->packedParcel($orderId) ?? $this->parcelFor($quantities)];
    }

    /**
     * The package the packing step recorded for the next shipment: what staff measured and weighed beats what the product data
     * computes, so the shipment, its label and the packing record never disagree (B-007). One package is shipped per shipment, in the order
     * they were packed.
     */
    private function packedParcel(int $orderId): ?Parcel
    {
        $sent = DB::table('shipments')->where('order_id', $orderId)->whereNotIn('status', [ShipmentStatus::Cancelled->value, ShipmentStatus::ReturnedToSender->value])->count();
        $package = DB::table('order_packages')->where('order_id', $orderId)->orderBy('package_no')->skip($sent)->first(['length_mm', 'width_mm', 'height_mm', 'weight_g']);

        return $package === null ? null : new Parcel((int) $package->length_mm, (int) $package->width_mm, (int) $package->height_mm, (int) $package->weight_g);
    }

    /**
     * @param  array<int, int>  $quantities
     */
    private function parcelFor(array $quantities): ?Parcel
    {
        if ($quantities === []) {
            return null;
        }

        $lines = DB::table('order_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->leftJoin('product_variants as v', 'v.id', '=', 'i.variant_id')->whereIn('i.id', array_keys($quantities))->orderBy('i.line_no')
            ->get(['i.id', 'i.product_id', 'i.width_mm', 'i.height_mm', 'i.item_kind as type', 'p.package_padding_mm', 'v.package_length_mm', 'v.package_width_mm', 'v.package_height_mm', 'v.weight_g'])
            ->map(static function (stdClass $line) use ($quantities): stdClass {
                $line->quantity = $quantities[(int) $line->id];

                return $line;
            });

        try {
            return $this->packages->packLines($lines->all())[0] ?? null;
        } catch (ShippingException) {
            return null;
        }
    }
}
