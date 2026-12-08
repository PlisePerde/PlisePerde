<?php

declare(strict_types=1);

namespace App\Exceptions\Regions;

use RuntimeException;

/**
 * No usable exchange rate exists for a currency and the source could not give a new one right now (BLG-15).
 */
final class FxRateUnavailableException extends RuntimeException
{
    public static function for(string $currency): self
    {
        return new self('No usable exchange rate for '.$currency.'.');
    }
}
