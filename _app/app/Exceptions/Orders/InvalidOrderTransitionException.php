<?php

declare(strict_types=1);

namespace App\Exceptions\Orders;

use RuntimeException;

final class InvalidOrderTransitionException extends RuntimeException
{
    public static function notAllowed(string $from, string $to): self
    {
        return new self("An order cannot move from {$from} to {$to}.");
    }

    public static function stale(): self
    {
        return new self('The order changed while this action was running.');
    }

    public static function reasonRequired(): self
    {
        return new self('A manual change needs a note.');
    }

    public static function roleNotAllowed(string $from, string $to): self
    {
        return new self("This role may not move an order from {$from} to {$to}.");
    }

    public static function cancellationRefused(): self
    {
        return new self('A made-to-measure order already in production cannot be cancelled.');
    }

    public static function materialNotArrived(): self
    {
        return new self('A standard line still waits for stock, so the parcel cannot be closed.');
    }

    public static function productionNotPassed(): self
    {
        return new self('An order is packed only after every production job passed quality control.');
    }
}
