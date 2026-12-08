<?php

declare(strict_types=1);

namespace App\Exceptions\Merchant;

use RuntimeException;

/**
 * The Merchant API (or its token endpoint) refused or could not be reached; the message never contains credentials.
 */
final class MerchantApiException extends RuntimeException
{
    public static function rejected(string $call, int $status, string $reason): self
    {
        return new self('Merchant API '.$call.' failed with '.$status.': '.$reason);
    }

    public static function unreachable(string $call): self
    {
        return new self('Merchant API '.$call.' could not be reached.');
    }

    public static function token(string $reason): self
    {
        return new self('Merchant API access token unavailable: '.$reason);
    }
}
