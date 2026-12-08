<?php

declare(strict_types=1);

namespace App\Exceptions\Routing;

use InvalidArgumentException;

final class InvalidSlugException extends InvalidArgumentException
{
    public static function for(string $slug): self
    {
        return new self("The slug \"{$slug}\" is too long, or is only digits or looks like an identifier.");
    }
}
