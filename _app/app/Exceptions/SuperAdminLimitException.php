<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class SuperAdminLimitException extends RuntimeException
{
    public static function create(int $max): self
    {
        return new self(__('admin.errors.super_admin_limit', ['max' => $max]));
    }
}
