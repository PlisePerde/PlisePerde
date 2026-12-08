<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class RoleInUseException extends RuntimeException
{
    public static function create(): self
    {
        return new self(__('admin.errors.role_in_use'));
    }
}
