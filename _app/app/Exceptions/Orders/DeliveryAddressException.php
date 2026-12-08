<?php

declare(strict_types=1);

namespace App\Exceptions\Orders;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class DeliveryAddressException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'delivery_address';

    public static function closed(): self
    {
        return self::because('closed', 'The delivery address can be corrected only before a shipment exists.');
    }

    public static function reasonRequired(): self
    {
        return self::because('reason_required', 'A delivery address correction needs a reason.');
    }

    public static function incomplete(): self
    {
        return self::because('incomplete', 'The corrected address misses a name, a street line, a district or a province.');
    }

    public static function serviceArea(): self
    {
        return self::because('service_area', 'An order with a service keeps its province and district.');
    }

    public static function unchanged(): self
    {
        return self::because('unchanged', 'Nothing in the address changed.');
    }
}
