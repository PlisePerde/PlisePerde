<?php

declare(strict_types=1);

namespace App\Exceptions\Shipping;

use RuntimeException;

final class RateTierException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function overlap(): self
    {
        return new self('This price tier overlaps an existing tier of the same carrier, zone and basis.', 'overlap');
    }

    public static function fixedExists(): self
    {
        return new self('A fixed price already exists for this carrier and zone.', 'fixed_exists');
    }

    public static function invalidRange(): self
    {
        return new self('The tier needs a lower bound below its upper bound.', 'invalid_range');
    }
}
