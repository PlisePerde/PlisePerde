<?php

declare(strict_types=1);

namespace App\Exceptions\Orders;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class DeliveryNoticeException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'delivery_notice';

    public static function orderNotOpen(): self
    {
        return self::because('order_not_open', 'A delivery notice is sent only while the order is open.');
    }

    public static function noAddress(): self
    {
        return self::because('no_address', 'The order has no e-mail address.');
    }
}
