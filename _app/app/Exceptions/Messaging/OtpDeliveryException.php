<?php

declare(strict_types=1);

namespace App\Exceptions\Messaging;

use RuntimeException;

final class OtpDeliveryException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function channelUnavailable(): self
    {
        return new self('The channel is not set up for one-time codes.', 'channel_unavailable');
    }

    public static function notDelivered(): self
    {
        return new self('The code could not be handed to the carrier.', 'not_delivered');
    }
}
