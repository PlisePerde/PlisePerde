<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use RuntimeException;

final class InventoryOperationException extends RuntimeException
{
    /**
     * A repeated operation key that names a different stock effect (STK-10).
     */
    public static function keyReused(string $operationKey): self
    {
        return new self("The stock operation key {$operationKey} was already used for a different effect.");
    }

    public static function notReversible(int $movementId): self
    {
        return new self("Movement {$movementId} cannot be reversed.");
    }
}
