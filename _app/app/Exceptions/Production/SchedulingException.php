<?php

declare(strict_types=1);

namespace App\Exceptions\Production;

use RuntimeException;

final class SchedulingException extends RuntimeException
{
    public static function noCapacity(string $key): self
    {
        return new self("No production capacity is defined for {$key} within the next year.");
    }
}
