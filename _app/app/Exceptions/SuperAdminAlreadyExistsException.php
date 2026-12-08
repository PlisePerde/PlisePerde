<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class SuperAdminAlreadyExistsException extends RuntimeException
{
    public static function create(): self
    {
        return new self('A super admin already exists; the installer never creates a second one.');
    }
}
