<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Carrier-neutral shipment status (`shipments.status`); carrier statuses are mapped onto it.
 */
enum ShipmentStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Created = 'created';
    case HandedOver = 'handed_over';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case DeliveryFailed = 'delivery_failed';
    case ReturnedToSender = 'returned_to_sender';
    case Cancelled = 'cancelled';

    public static function labelGroup(): string
    {
        return 'admin.shipments.statuses';
    }
}
