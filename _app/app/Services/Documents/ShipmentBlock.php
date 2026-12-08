<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\ShipmentStatus;
use App\Services\Shipping\CarrierNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use stdClass;

/**
 * The shipping block of a document (documents.md §2 "Kargo"): carrier, tracking number (or "not assigned yet"), weight and
 * the number of parcels. One shipment is one parcel; cancelled shipments are not parcels.
 */
final readonly class ShipmentBlock
{
    public function __construct(private CarrierNames $carriers) {}

    private const int GRAMS_PER_KILOGRAM = 1000;

    /**
     * @return array{parcels: int, rows: list<array{carrier: string, tracking: string, weight: string|null}>}|null null before anything was packed
     */
    public function for(int $orderId, string $locale): ?array
    {
        $shipments = DB::table('shipments')->where('order_id', $orderId)->where('status', '!=', ShipmentStatus::Cancelled->value)->orderBy('id')->get();

        if ($shipments->isEmpty()) {
            return null;
        }

        return [
            'parcels' => $shipments->count(),
            'rows' => array_values($shipments->map(fn (stdClass $shipment): array => [
                'carrier' => $this->carriers->of($shipment->carrier_code),
                'tracking' => (string) ($shipment->tracking_number ?? __('documents_extra.delivery_note.tracking_pending', [], $locale)),
                'weight' => $this->weight($shipment->weight_g === null ? null : (int) $shipment->weight_g, $locale),
            ])->all()),
        ];
    }

    public function weight(?int $grams, string $locale): ?string
    {
        return $grams === null ? null : Number::format($grams / self::GRAMS_PER_KILOGRAM, 2, locale: $locale).' kg';
    }
}
