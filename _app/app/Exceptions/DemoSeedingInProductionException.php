<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class DemoSeedingInProductionException extends RuntimeException
{
    public static function for(string $seeder): self
    {
        return new self("Demo seeders never run in production ({$seeder}).");
    }
}
