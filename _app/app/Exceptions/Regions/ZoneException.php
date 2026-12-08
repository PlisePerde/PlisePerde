<?php

declare(strict_types=1);

namespace App\Exceptions\Regions;

use RuntimeException;

final class ZoneException extends RuntimeException
{
    public static function lastCountry(): self
    {
        return new self('The last country of a live zone cannot be removed.');
    }

    public static function rateGap(): self
    {
        return new self('This end date would leave a live zone without a current rate for an active tax class.');
    }
}
