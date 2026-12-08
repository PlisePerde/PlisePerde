<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A change that would break the hard limits of the workshop and installer roles (PER-08) was refused and rolled back.
 */
final class RoleLimitException extends RuntimeException
{
    public static function combination(): self
    {
        return new self((string) __('admin_roles.restricted_role_alone'));
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function permissions(string $role, array $permissions): self
    {
        return new self((string) __('admin_roles.restricted_role_permissions', ['role' => $role, 'permissions' => implode(', ', $permissions)]));
    }
}
