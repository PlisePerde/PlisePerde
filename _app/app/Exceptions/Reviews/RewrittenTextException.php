<?php

declare(strict_types=1);

namespace App\Exceptions\Reviews;

use InvalidArgumentException;

/**
 * A redaction tried to change a customer's words instead of masking them.
 */
final class RewrittenTextException extends InvalidArgumentException
{
    public static function create(): self
    {
        return new self('A redaction may only mask or empty the original text.');
    }
}
