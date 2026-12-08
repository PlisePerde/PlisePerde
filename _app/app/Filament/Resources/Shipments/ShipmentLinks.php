<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shipments;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\TrackingLink;

/**
 * Where a shipment row leads: its order (for staff who may open it) and the carrier's tracking page.
 */
final class ShipmentLinks
{
    public static function order(Shipment $shipment): ?string
    {
        $order = Order::query()->find($shipment->getAttribute('order_id'));

        return $order instanceof Order && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
    }

    /**
     * The same address the customer's order page builds from the carrier's template.
     */
    public static function tracking(Shipment $shipment): ?string
    {
        $template = $shipment->getAttribute('tracking_template');
        $number = $shipment->getAttribute('tracking_number');

        return TrackingLink::for(is_string($template) ? $template : null, is_string($number) ? $number : null);
    }
}
