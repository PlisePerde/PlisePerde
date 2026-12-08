<?php

declare(strict_types=1);

namespace App\Services\Errors;

use Illuminate\Support\Str;

/**
 * Short per-request reference shown to the visitor and written to the log context (ERR-05).
 */
final class ErrorReference
{
    private const int LENGTH = 10;

    private ?string $value = null;

    public function value(): string
    {
        return $this->value ??= Str::upper(Str::substr((string) Str::ulid(), -self::LENGTH));
    }
}
