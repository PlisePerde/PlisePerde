<?php

declare(strict_types=1);

namespace App\Exceptions\Promotions;

use RuntimeException;

/**
 * The promotion was changed by someone else after this edit started (optimistic lock on `promotions.version`).
 */
final class PromotionConflictException extends RuntimeException
{
    public static function stale(): self
    {
        return new self('The promotion changed since it was opened.');
    }
}
