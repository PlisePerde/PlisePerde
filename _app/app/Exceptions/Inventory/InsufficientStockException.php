<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use RuntimeException;

final class InsufficientStockException extends RuntimeException
{
    /** True when the free stock of the material would do but the lot (or the unlotted stock) asked for does not. */
    public bool $isLotShortage = false;

    public static function forMaterial(int $materialId, int $requested): self
    {
        return new self("Material {$materialId} has less than {$requested} units available.");
    }

    /** The configuration hash of the cart line that could not be covered, so the cart can mark it (STK-19). */
    public ?string $lineHash = null;

    public static function onLine(int $materialId, int $requested, string $lineHash): self
    {
        $exception = self::forMaterial($materialId, $requested);
        $exception->lineHash = $lineHash;

        return $exception;
    }

    public static function forLot(int $materialId, int $requested): self
    {
        $exception = new self("The chosen lot of material {$materialId} holds less than {$requested} units.");
        $exception->isLotShortage = true;

        return $exception;
    }
}
