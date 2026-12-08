<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A change the protected maintenance account does not accept from the application (ADR 0298).
 */
final class ProtectedAccountException extends RuntimeException
{
    public static function create(): self
    {
        return new self('The protected maintenance account cannot be changed this way.');
    }
}
