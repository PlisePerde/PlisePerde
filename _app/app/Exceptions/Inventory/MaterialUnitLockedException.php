<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use RuntimeException;

final class MaterialUnitLockedException extends RuntimeException
{
    public static function for(string $materialCode): self
    {
        return new self("The unit of material {$materialCode} cannot change once it has stock movements (STK-03).");
    }
}
