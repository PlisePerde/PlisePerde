<?php

declare(strict_types=1);

namespace App\Exceptions\Regions;

use RuntimeException;

/**
 * A tax class that products use cannot be switched off: their VAT could no longer be kept covered.
 */
final class TaxClassInUseException extends RuntimeException
{
    public static function create(int $products): self
    {
        return new self('The tax class is used by '.$products.' product(s) and cannot be switched off.');
    }
}
