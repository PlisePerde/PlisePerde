<?php

declare(strict_types=1);

namespace App\Exceptions\Regions;

use RuntimeException;

final class FxProviderException extends RuntimeException
{
    public static function unreachable(string $detail): self
    {
        return new self('The exchange rate source could not be read: '.$detail);
    }

    public static function notConfigured(): self
    {
        return new self('The exchange rate source has no API key.');
    }
}
