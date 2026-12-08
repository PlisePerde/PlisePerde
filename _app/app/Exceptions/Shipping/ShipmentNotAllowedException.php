<?php

declare(strict_types=1);

namespace App\Exceptions\Shipping;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class ShipmentNotAllowedException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'shipment';

    public static function orderNotReady(): self
    {
        return self::because('order_not_ready', 'Only a packed or shipped order can get a shipment.');
    }

    public static function incomplete(): self
    {
        return new self('A shipment needs a carrier, at least one line and, without a carrier driver, a tracking number.');
    }

    public static function exceedsOrdered(int $orderItemId): self
    {
        return self::because('exceeds_ordered', "Order line {$orderItemId} would ship more than ordered.");
    }

    public static function emptyShipment(): self
    {
        return self::because('empty', 'A shipment needs at least one line.');
    }

    public static function notCancellable(): self
    {
        return self::because('not_cancellable', 'Only a shipment that was not handed over can be cancelled.');
    }

    public static function trackingNumberRequired(): self
    {
        return self::because('tracking_required', 'A carrier without an API needs a tracking number typed by hand (KRG-26).');
    }
}
