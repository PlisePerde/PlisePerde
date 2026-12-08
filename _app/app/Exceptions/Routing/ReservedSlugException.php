<?php

declare(strict_types=1);

namespace App\Exceptions\Routing;

use RuntimeException;

final class ReservedSlugException extends RuntimeException
{
    public static function for(string $slug): self
    {
        return new self("The slug \"{$slug}\" is reserved for the system.");
    }
}
