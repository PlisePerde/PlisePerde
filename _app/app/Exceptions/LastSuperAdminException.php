<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class LastSuperAdminException extends RuntimeException
{
    public static function create(): self
    {
        return new self(__('admin.errors.last_super_admin'));
    }
}
