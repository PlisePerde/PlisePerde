<?php

declare(strict_types=1);

namespace App\Services\Audit\Archive;

use RuntimeException;

final class AuditArchiveException extends RuntimeException
{
    public static function unreadable(): self
    {
        return new self('The audit archive file could not be read.');
    }

    public static function notWritten(string $target): self
    {
        return new self('The audit archive could not be written to '.$target.'.');
    }
}
