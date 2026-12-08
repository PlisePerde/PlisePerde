<?php

declare(strict_types=1);

namespace App\Exceptions\Payments;

use RuntimeException;

final class ProviderException extends RuntimeException
{
    public static function sessionRefused(string $provider, string $reason): self
    {
        return new self($provider.' refused the payment session: '.$reason);
    }

    public static function notBridged(string $provider, string $operation): self
    {
        return new self($provider.' is a hosted provider; '.$operation.' goes through its payment form and notification, not this gateway.');
    }
}
