<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use RuntimeException;

/**
 * The new address or number is already in use by another account. The message shown never says whose it is.
 */
final class ContactUnavailableException extends RuntimeException
{
    private function __construct(public readonly string $channel)
    {
        parent::__construct('The new '.$channel.' cannot be used.');
    }

    public static function email(): self
    {
        return new self('email');
    }
}
